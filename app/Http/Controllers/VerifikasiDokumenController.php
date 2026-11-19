<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\DynamicTableRow;
use App\Models\DynamicTable;
use App\Models\Pegawai;

class VerifikasiDokumenController extends Controller
{
    /**
     * Tampilkan Halaman Utama Verifikasi Dokumen (Daftar Pegawai)
     */
    public function index(Request $request)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Akses tidak diizinkan. Menu ini khusus Administrator.');
        }

        // Sinkronisasi data: pastikan pegawai_id pada dokumen terisi jika ada user yang berelasi
        DB::table('dynamic_table_rows')
            ->join('users', 'dynamic_table_rows.user_id', '=', 'users.id')
            ->whereNull('dynamic_table_rows.pegawai_id')
            ->whereNotNull('users.pegawai_id')
            ->update(['dynamic_table_rows.pegawai_id' => DB::raw('users.pegawai_id')]);

        // Query daftar seluruh pegawai beserta relasi dan jumlah dokumennya
        $query = Pegawai::with('user')
            ->withCount([
                'dynamicTableRows as total_dokumen_count',
                'dynamicTableRows as menunggu_count' => function ($q) {
                    $q->where('status', 'menunggu');
                },
                'dynamicTableRows as terverifikasi_count' => function ($q) {
                    $q->where('status', 'terverifikasi');
                },
                'dynamicTableRows as ditolak_count' => function ($q) {
                    $q->where('status', 'ditolak');
                },
            ]);

        // Pencarian Nama, NIP, Jabatan, atau Unit Kerja
        if ($request->filled('q')) {
            $q = trim($request->q);
            $cleanQ = str_replace([' ', '-', '.'], '', $q);
            $query->where(function ($w) use ($q, $cleanQ) {
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('nip', 'like', "%{$q}%")
                  ->orWhereRaw("REPLACE(REPLACE(nip, ' ', ''), '-', '') LIKE ?", ["%{$cleanQ}%"])
                  ->orWhere('unit_kerja', 'like', "%{$q}%")
                  ->orWhere('jabatan', 'like', "%{$q}%");
            });
        }

        // Filter Berdasarkan Status Dokumen
        if ($request->filled('status_dokumen')) {
            $status = $request->status_dokumen;
            if ($status === 'menunggu') {
                $query->whereHas('dynamicTableRows', fn($q) => $q->where('status', 'menunggu'));
            } elseif ($status === 'terverifikasi') {
                $query->whereHas('dynamicTableRows', fn($q) => $q->where('status', 'terverifikasi'));
            } elseif ($status === 'ditolak') {
                $query->whereHas('dynamicTableRows', fn($q) => $q->where('status', 'ditolak'));
            } elseif ($status === 'ada') {
                $query->has('dynamicTableRows');
            } elseif ($status === 'belum') {
                $query->doesntHave('dynamicTableRows');
            }
        }

        // Filter Berdasarkan Unit Kerja
        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', $request->unit_kerja);
        }

        // Statistik Ringkasan Dokumen
        $stats = [
            'total_pegawai' => Pegawai::count(),
            'perlu_verifikasi' => Pegawai::whereHas('dynamicTableRows', fn($q) => $q->where('status', 'menunggu'))->count(),
            'total_berkas_menunggu' => DynamicTableRow::where('status', 'menunggu')->count(),
            'total_berkas_terverifikasi' => DynamicTableRow::where('status', 'terverifikasi')->count(),
        ];

        // Daftar Unit Kerja untuk filter dropdown
        $unitKerjaList = Pegawai::whereNotNull('unit_kerja')
            ->where('unit_kerja', '!=', '')
            ->distinct()
            ->orderBy('unit_kerja', 'asc')
            ->pluck('unit_kerja');

        // Urutan: Pegawai yang memiliki berkas 'menunggu' prioritas di atas, lalu urut nama
        $perPage = in_array((int)$request->per_page, [10, 25, 50, 100]) ? (int)$request->per_page : 10;
        $pegawais = $query->orderByDesc('menunggu_count')
                          ->orderByDesc('total_dokumen_count')
                          ->orderBy('nama', 'asc')
                          ->paginate($perPage)
                          ->withQueryString();

        return view('verifikasi-dokumen.index', compact('pegawais', 'stats', 'unitKerjaList'));
    }

    /**
     * Tampilkan Halaman Terpisah: Berkas / Dokumen Khusus Pegawai Tersebut
     */
    public function show(Request $request, $id)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Akses tidak diizinkan. Menu ini khusus Administrator.');
        }

        $pegawai = Pegawai::with('user')->findOrFail($id);

        // Ambil daftar tabel dinamis untuk filter
        $tables = DynamicTable::orderBy('urutan', 'asc')->get();

        // Query baris dokumen hanya milik pegawai tersebut
        $query = DynamicTableRow::with([
            'table.columns' => function ($q) {
                $q->orderBy('urutan', 'asc');
            },
            'user'
        ])->where(function ($q) use ($pegawai) {
            $q->where('pegawai_id', $pegawai->id);
            if ($pegawai->user) {
                $q->orWhere('user_id', $pegawai->user->id);
            }
        });

        // Filter Tabel
        if ($request->filled('tabel_id')) {
            $query->where('dynamic_table_id', $request->tabel_id);
        }

        // Filter Status Verifikasi
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Pencarian Nama Tabel Dokumen
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->whereHas('table', function ($qt) use ($search) {
                $qt->where('nama', 'like', "%{$search}%");
            });
        }

        // Statistik dokumen khusus pegawai ini
        $baseQuery = DynamicTableRow::where(function ($q) use ($pegawai) {
            $q->where('pegawai_id', $pegawai->id);
            if ($pegawai->user) {
                $q->orWhere('user_id', $pegawai->user->id);
            }
        });

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
            'terverifikasi' => (clone $baseQuery)->where('status', 'terverifikasi')->count(),
            'ditolak' => (clone $baseQuery)->where('status', 'ditolak')->count(),
        ];

        $rows = $query->latest()->paginate(10)->withQueryString();

        return view('verifikasi-dokumen.show', compact('pegawai', 'rows', 'tables', 'stats'));
    }

    /**
     * Update Status Verifikasi (Setujui / Tolak / Reset)
     */
    public function updateStatus(Request $request, $id)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $validated = $request->validate([
            'status' => 'required|in:terverifikasi,ditolak,menunggu',
            'catatan' => 'nullable|string|max:500',
        ]);

        $row = DynamicTableRow::with(['table', 'pegawai'])->findOrFail($id);
        $row->update([
            'status' => $validated['status'],
            'catatan' => $validated['catatan'] ?? ($validated['status'] === 'terverifikasi' ? null : $row->catatan),
        ]);

        $statusText = [
            'terverifikasi' => 'berhasil diverifikasi (disetujui)',
            'ditolak' => 'telah ditolak',
            'menunggu' => 'dikembalikan ke status menunggu verifikasi',
        ][$validated['status']] ?? 'berhasil diperbarui';

        $namaPegawai = $row->pegawai ? $row->pegawai->nama : 'Pegawai';
        return back()->with('success', "Dokumen \"{$row->table?->nama}\" milik {$namaPegawai} {$statusText}.");
    }

    /**
     * Hapus Dokumen
     */
    public function destroy($id)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $row = DynamicTableRow::findOrFail($id);

        if (is_array($row->values)) {
            foreach ($row->values as $val) {
                if (is_array($val) && !empty($val['file_path'])) {
                    Storage::disk('public')->delete($val['file_path']);
                }
            }
        }

        $row->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
