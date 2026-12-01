<?php

namespace App\Http\Controllers;

use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;
use App\Models\DynamicTableRow;
use App\Models\Pegawai;
use App\Services\DynamicDocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalPegawaiController extends Controller
{
    public function __construct(
        private readonly DynamicDocumentService $documentService
    ) {}

    /**
     * Halaman Profil Saya untuk Pegawai
     */
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Cari data pegawai berdasarkan relasi atau NIP
        $pegawai = $user->pegawai ?: Pegawai::where('nip', $user->nip)->first();

        return view('portal.index', compact('user', 'pegawai'));
    }

    /**
     * Halaman Menu Dokumen untuk Pegawai
     */
    public function dokumen(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $pegawai = $user->pegawai ?: Pegawai::where('nip', $user->nip)->first();

        // Ambil tabel dinamis yang aktif beserta kolom-kolomnya
        $tables = DynamicTable::with(['columns' => function ($q) {
            $q->orderBy('urutan', 'asc');
        }])->where('is_active', true)->orderBy('urutan', 'asc')->get();

        $allPegawais = collect();
        $targetPegawai = $pegawai;

        if ($user->isAdmin()) {
            $allPegawais = Pegawai::orderBy('nama', 'asc')->get(['id', 'nama', 'nip']);
            if ($request->filled('pegawai_id')) {
                $targetPegawai = Pegawai::find($request->pegawai_id) ?: $targetPegawai;
            }
            if (!$targetPegawai && $allPegawais->isNotEmpty()) {
                $targetPegawai = $allPegawais->first();
            }
        }

        // Ambil data baris dokumen untuk SEMUA tabel dinamis milik user/pegawai yang sedang aktif
        $tableIds = $tables->pluck('id');
        $rowsQuery = DynamicTableRow::whereIn('dynamic_table_id', $tableIds);

        if ($user->isPegawai()) {
            $rowsQuery->where(function ($q) use ($user, $pegawai) {
                $q->where('user_id', $user->id);
                if ($pegawai) {
                    $q->orWhere('pegawai_id', $pegawai->id);
                }
            });
        } else {
            if ($targetPegawai) {
                $rowsQuery->where(function ($q) use ($targetPegawai) {
                    $q->where('pegawai_id', $targetPegawai->id);
                    if ($targetPegawai->user) {
                        $q->orWhere('user_id', $targetPegawai->user->id);
                    }
                });
            } else {
                $rowsQuery->where('user_id', $user->id);
            }
        }

        $rowsByTableRaw = $rowsQuery->latest()->get()->groupBy('dynamic_table_id');
        $rowsByTable = collect();
        foreach ($tables as $t) {
            $rowsByTable->put($t->id, $this->documentService->sortRowsByConfiguredOrder($t, $rowsByTableRaw->get($t->id) ?? collect()));
        }

        $viewData = $this->documentService->buildViewData($tables, $rowsByTable);
        $totalFilesCount = $viewData['totalFilesCount'];
        $tablePayloads = $viewData['tablePayloads'];
        $maxFileMb = DynamicTableColumn::MAX_FILE_SIZE_MB;

        return view('portal.dokumen', compact(
            'user',
            'pegawai',
            'tables',
            'rowsByTable',
            'allPegawais',
            'targetPegawai',
            'totalFilesCount',
            'tablePayloads',
            'maxFileMb'
        ));
    }

    /**
     * Handler Upload Dokumen per Nama Dokumen (Deskripsi & File max 10 MB statik)
     */
    public function uploadDokumen(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $pegawai = $user->pegawai ?: Pegawai::where('nip', $user->nip)->first();

        if ($user->isAdmin() && $request->filled('target_pegawai_id')) {
            $pegawai = Pegawai::find($request->target_pegawai_id) ?: $pegawai;
        }

        $table = DynamicTable::with('columns')->findOrFail($request->input('dynamic_table_id'));

        $this->documentService->upsertDocumentRow($request, $table, $pegawai, $user, false);

        return redirect()->route('portal.dokumen')
            ->with('success', 'Dokumen berhasil disimpan.');
    }

    /**
     * Verifikasi Dokumen oleh Admin / Superadmin
     */
    public function verifikasiDokumen(Request $request, $id)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk memverifikasi dokumen.');
        }

        $validated = $request->validate([
            'status' => 'required|in:terverifikasi,ditolak,menunggu',
            'catatan' => 'nullable|string|max:500',
        ]);

        $row = DynamicTableRow::findOrFail($id);
        $row->update([
            'status' => $validated['status'],
            'catatan' => $validated['catatan'] ?? $row->catatan,
        ]);

        $statusLabel = [
            'terverifikasi' => 'diverifikasi (disetujui)',
            'ditolak' => 'ditolak',
            'menunggu' => 'dikembalikan ke status menunggu verifikasi',
        ][$validated['status']] ?? 'diperbarui';

        return back()->with('success', "Dokumen berhasil {$statusLabel}.");
    }

    /**
     * Hapus Dokumen yang Diunggah
     */
    public function destroyDokumen($id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $pegawai = $user->pegawai ?: Pegawai::where('nip', $user->nip)->first();
        $row = DynamicTableRow::findOrFail($id);

        $ownsByUser = $row->user_id === $user->id;
        $ownsByPegawai = $pegawai && $row->pegawai_id === $pegawai->id;

        if ($user->isPegawai() && !$ownsByUser && !$ownsByPegawai) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menghapus dokumen ini.');
        }

        $row->deleteStoredFiles();
        $row->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    /**
     * Perbarui data kontak pegawai secara mandiri
     */
    public function updateKontak(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $pegawai = $user->pegawai ?: Pegawai::where('nip', $user->nip)->first();

        if (!$pegawai) {
            return back()->with('error', 'Data profil kepegawaian tidak ditemukan.');
        }

        $validated = $request->validate([
            'email' => 'nullable|email|max:255',
            'no_hp' => 'nullable|string|max:50',
            'alamat' => 'nullable|string|max:1000',
        ], [
            'email.email' => 'Format email resmi tidak valid.',
        ]);

        $pegawai->update([
            'email' => $validated['email'] ?? null,
            'no_hp' => $validated['no_hp'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ]);

        // Sinkronkan email user jika terisi
        if (!empty($validated['email'])) {
            $user->update(['email' => $validated['email']]);
        }

        return back()->with('success', 'Data kontak Anda berhasil diperbarui.');
    }
}
