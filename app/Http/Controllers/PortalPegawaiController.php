<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Pegawai;
use App\Models\DynamicTable;
use App\Models\DynamicTableRow;

class PortalPegawaiController extends Controller
{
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

        $rowsByTable = $rowsQuery->latest()->get()->groupBy('dynamic_table_id');

        // Tentukan tabel mana yang sedang dipilih di Card Kiri (Master-Detail)
        $selectedTableId = $request->input('tabel_id') ?: $request->input('edit_tabel_id');
        $selectedTable = $tables->firstWhere('id', $selectedTableId) ?: $tables->first();

        return view('portal.dokumen', compact(
            'user', 
            'pegawai', 
            'tables', 
            'rowsByTable', 
            'allPegawais', 
            'targetPegawai',
            'selectedTable'
        ));
    }

    /**
     * Handler Upload Dokumen Berdasarkan Kolom Dinamis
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

        $tableId = $request->input('dynamic_table_id');
        $table = DynamicTable::with('columns')->findOrFail($tableId);

        // Ambil data baris dokumen sebelumnya jika ada
        $existingRow = DynamicTableRow::where('dynamic_table_id', $table->id)
            ->where(function ($q) use ($user, $pegawai) {
                if ($pegawai) {
                    $q->where('pegawai_id', $pegawai->id);
                    if ($pegawai->user) {
                        $q->orWhere('user_id', $pegawai->user->id);
                    }
                } else {
                    $q->where('user_id', $user->id);
                }
            })
            ->latest()
            ->first();

        $rules = [];
        $messages = [];
        $values = ($existingRow && is_array($existingRow->values)) ? $existingRow->values : [];

        foreach ($table->columns as $col) {
            if ($col->tipe === 'upload_file') {
                $fileKey = 'kolom_file_' . $col->id;
                $fileRules = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx'];

                // Batas ukuran berkas mengikuti nilai MB yang diatur admin di Tabel User
                if (!empty($col->opsi) && is_numeric($col->opsi) && (int)$col->opsi > 0) {
                    $maxMb = (int)$col->opsi;
                    $maxKb = $maxMb * 1024;
                    $fileRules[] = "max:{$maxKb}";
                    $messages["{$fileKey}.max"] = "Ukuran berkas \"{$col->nama_kolom}\" maksimal {$maxMb} MB.";
                }

                $hasExistingFile = $existingRow && !empty($existingRow->values[$col->id]['file_path']);

                if ($col->is_wajib && !$hasExistingFile) {
                    $fileRules[0] = 'required';
                }

                $rules[$fileKey] = $fileRules;
                $messages["{$fileKey}.required"] = "Berkas untuk kolom \"{$col->nama_kolom}\" wajib diunggah.";
                $messages["{$fileKey}.mimes"] = "Format berkas \"{$col->nama_kolom}\" harus PDF, JPG, PNG, DOC/DOCX, atau XLS/XLSX.";
            } else {
                $inputKey = "kolom.{$col->id}";
                $colRules = ['nullable'];

                if ($col->is_wajib) {
                    $colRules = ['required'];
                }

                if ($col->tipe === 'angka') {
                    $colRules[] = 'numeric';
                } elseif ($col->tipe === 'tanggal') {
                    $colRules[] = 'date';
                }

                $rules[$inputKey] = $colRules;
                $messages["{$inputKey}.required"] = "Kolom \"{$col->nama_kolom}\" wajib diisi.";
                $messages["{$inputKey}.numeric"] = "Kolom \"{$col->nama_kolom}\" harus berupa angka.";
                $messages["{$inputKey}.date"] = "Format tanggal pada kolom \"{$col->nama_kolom}\" tidak valid.";
            }
        }

        $request->validate($rules, $messages);

        // Proses data dan upload berkas
        $inputs = $request->input('kolom', []);

        foreach ($table->columns as $col) {
            if ($col->tipe === 'upload_file') {
                $fileKey = 'kolom_file_' . $col->id;
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $originalName = $file->getClientOriginalName();
                    $sizeBytes = $file->getSize();
                    $sizeFormatted = $sizeBytes >= 1048576 
                        ? number_format($sizeBytes / 1048576, 1) . ' MB' 
                        : number_format($sizeBytes / 1024, 0) . ' KB';

                    $path = $file->store('dokumen', 'public');

                    $values[$col->id] = [
                        'original_name' => $originalName,
                        'file_path' => $path,
                        'file_size' => $sizeFormatted,
                    ];
                } elseif ($existingRow && !empty($existingRow->values[$col->id]['file_path'])) {
                    $values[$col->id] = $existingRow->values[$col->id];
                } else {
                    $values[$col->id] = null;
                }
            } else {
                $values[$col->id] = $inputs[$col->id] ?? ($existingRow->values[$col->id] ?? null);
            }
        }

        if ($existingRow) {
            $existingRow->update([
                'values' => $values,
                'status' => 'menunggu',
            ]);
        } else {
            DynamicTableRow::create([
                'dynamic_table_id' => $table->id,
                'user_id' => $pegawai && $pegawai->user ? $pegawai->user->id : $user->id,
                'pegawai_id' => $pegawai ? $pegawai->id : null,
                'values' => $values,
                'status' => 'menunggu',
            ]);
        }

        $redirectParams = ['tabel_id' => $table->id];
        if ($user->isAdmin() && $pegawai) {
            $redirectParams['pegawai_id'] = $pegawai->id;
        }

        return redirect()->route('portal.dokumen', $redirectParams)
            ->with('success', 'Dokumen "' . $table->nama . '" berhasil disimpan dan diunggah.');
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
        $row = DynamicTableRow::findOrFail($id);

        if ($user->isPegawai() && $row->user_id !== $user->id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menghapus dokumen ini.');
        }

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
