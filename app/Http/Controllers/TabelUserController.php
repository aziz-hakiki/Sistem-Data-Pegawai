<?php

namespace App\Http\Controllers;

use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TabelUserController extends Controller
{
    /**
     * Tampilkan konfigurasi tabel user dinamis (Nama Tabel + Daftar Nama Dokumen).
     */
    public function index(Request $request)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard')->with('error', 'Akses terbatas untuk administrator.');
        }

        $tables = DynamicTable::with('columns')->orderBy('urutan', 'asc')->get();

        $selectedTable = null;
        if ($request->filled('tabel_id')) {
            $selectedTable = $tables->firstWhere('id', (int) $request->tabel_id);
        }

        if (!$selectedTable && $tables->isNotEmpty()) {
            $selectedTable = $tables->first();
        }

        $selectedDocumentNames = $selectedTable ? $selectedTable->getDocumentNames() : [];
        $maxFileMb = DynamicTableColumn::MAX_FILE_SIZE_MB;

        return view('tabel-user.index', compact(
            'tables',
            'selectedTable',
            'selectedDocumentNames',
            'maxFileMb'
        ));
    }

    /**
     * Buat tabel dinamis baru dengan nama tabel dan kolom statik bawaan.
     */
    public function store(Request $request)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:255',
            'documents' => 'nullable|array',
            'documents.*' => 'nullable|string|max:150',
        ], [
            'nama.required' => 'Nama tabel wajib diisi.',
            'documents.*.max' => 'Nama dokumen maksimal 150 karakter.',
        ]);

        $docNames = DynamicTableColumn::normalizeOptions($request->input('documents', []));
        $maxUrutan = DynamicTable::max('urutan') ?? 0;

        $table = DB::transaction(function () use ($request, $maxUrutan, $docNames) {
            $table = DynamicTable::create([
                'nama' => trim((string) $request->nama),
                'deskripsi' => $request->deskripsi,
                'is_active' => true,
                'urutan' => $maxUrutan + 1,
            ]);

            $table->syncCanonicalColumns($docNames);

            return $table;
        });

        return redirect()->route('tabel-user.index', ['tabel_id' => $table->id])
            ->with('success', 'Tabel "' . $table->nama . '" berhasil ditambahkan.');
    }

    /**
     * Simpan perubahan nama tabel dan daftar nama dokumen (kolom Deskripsi & File tetap statik).
     */
    public function update(Request $request, $id)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $table = DynamicTable::with('columns')->findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'documents' => 'required|array|min:1',
            'documents.*.nama' => 'required|string|max:150',
            'documents.*.old_nama' => 'nullable|string|max:150',
        ], [
            'nama.required' => 'Nama tabel tidak boleh kosong.',
            'documents.required' => 'Minimal harus memiliki 1 nama dokumen.',
            'documents.min' => 'Minimal harus memiliki 1 nama dokumen.',
            'documents.*.nama.required' => 'Nama dokumen tidak boleh kosong.',
            'documents.*.nama.max' => 'Nama dokumen maksimal 150 karakter.',
        ]);

        $rawNames = [];
        $renameMap = [];
        foreach ($request->input('documents', []) as $docItem) {
            $newName = trim((string) ($docItem['nama'] ?? ''));
            $oldName = trim((string) ($docItem['old_nama'] ?? ''));
            if ($newName !== '') {
                $rawNames[] = $newName;
                if ($oldName !== '' && $oldName !== $newName) {
                    $renameMap[$oldName] = $newName;
                }
            }
        }

        $docNames = DynamicTableColumn::normalizeOptions($rawNames);
        if (empty($docNames)) {
            throw ValidationException::withMessages([
                'documents' => ['Minimal harus memiliki 1 nama dokumen yang valid.'],
            ]);
        }

        DB::transaction(function () use ($table, $request, $docNames, $renameMap) {
            $table->update([
                'nama' => trim((string) $request->nama),
                'deskripsi' => $request->deskripsi,
                'is_active' => $request->boolean('is_active'),
            ]);

            $table->syncCanonicalColumns($docNames, $renameMap);
        });

        return redirect()->route('tabel-user.index', ['tabel_id' => $table->id])
            ->with('success', 'Konfigurasi tabel "' . $table->nama . '" berhasil disimpan.');
    }

    /**
     * Hapus tabel dinamis beserta berkas fisik barisnya.
     */
    public function destroy($id)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $table = DynamicTable::findOrFail($id);
        $nama = $table->nama;

        foreach ($table->rows()->get() as $row) {
            $row->deleteStoredFiles();
        }

        $table->delete();

        return redirect()->route('tabel-user.index')
            ->with('success', 'Tabel "' . $nama . '" berhasil dihapus.');
    }
}
