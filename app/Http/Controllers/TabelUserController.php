<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;
use App\Models\DynamicTableRow;

class TabelUserController extends Controller
{
    /**
     * Tampilkan konfigurasi tabel user dinamis
     */
    public function index(Request $request)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard')->with('error', 'Akses terbatas untuk administrator.');
        }

        $tables = DynamicTable::with('columns')->orderBy('urutan', 'asc')->get();

        $selectedTable = null;
        if ($request->filled('tabel_id')) {
            $selectedTable = $tables->firstWhere('id', (int)$request->tabel_id);
        }

        if (!$selectedTable && $tables->isNotEmpty()) {
            $selectedTable = $tables->first();
        }

        $columnTypes = [
            'dropdown' => 'Dropdown',
            'teks' => 'Teks',
            'teks_panjang' => 'Teks panjang',
            'tanggal' => 'Tanggal',
            'upload_file' => 'Upload file',
            'angka' => 'Angka',
        ];

        return view('tabel-user.index', compact('tables', 'selectedTable', 'columnTypes'));
    }

    /**
     * Buat tabel dinamis baru
     */
    public function store(Request $request)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:255',
        ], [
            'nama.required' => 'Nama tabel wajib diisi.',
        ]);

        $maxUrutan = DynamicTable::max('urutan') ?? 0;

        $table = DB::transaction(function () use ($request, $maxUrutan) {
            $table = DynamicTable::create([
                'nama' => $request->nama,
                'deskripsi' => $request->deskripsi,
                'is_active' => true,
                'urutan' => $maxUrutan + 1,
            ]);

            // Tambahkan kolom default awal
            $table->columns()->create([
                'nama_kolom' => 'Keterangan',
                'tipe' => 'teks',
                'is_wajib' => false,
                'urutan' => 1,
            ]);

            return $table;
        });

        return redirect()->route('tabel-user.index', ['tabel_id' => $table->id])
            ->with('success', 'Tabel "' . $table->nama . '" berhasil ditambahkan.');
    }

    /**
     * Simpan perubahan tabel dan daftar kolom
     */
    public function update(Request $request, $id)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $table = DynamicTable::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'columns' => 'required|array|min:1',
            'columns.*.nama_kolom' => 'required|string|max:100',
            'columns.*.tipe' => 'required|string',
            'columns.*.is_wajib' => 'nullable',
            'columns.*.opsi' => 'nullable|string|max:1000',
        ], [
            'nama.required' => 'Nama tabel tidak boleh kosong.',
            'columns.required' => 'Minimal harus memiliki 1 kolom.',
            'columns.*.nama_kolom.required' => 'Nama kolom tidak boleh kosong.',
        ]);

        $oldColumns = $table->columns()->get()->keyBy('id');

        DB::transaction(function () use ($table, $request, $oldColumns) {
            // Update info tabel
            $table->update([
                'nama' => $request->nama,
                'deskripsi' => $request->deskripsi,
                'is_active' => $request->boolean('is_active'),
            ]);

            // Sync kolom
            $keepColumnIds = [];
            $order = 1;

            foreach ($request->columns as $colData) {
                $isWajib = !empty($colData['is_wajib']) && ($colData['is_wajib'] == '1' || $colData['is_wajib'] === true || $colData['is_wajib'] === 'true');

                $opsiValue = isset($colData['opsi']) && trim($colData['opsi']) !== '' ? trim($colData['opsi']) : null;

                if (!empty($colData['id']) && $existingCol = $table->columns()->find($colData['id'])) {
                    $existingCol->update([
                        'nama_kolom' => $colData['nama_kolom'],
                        'tipe' => $colData['tipe'],
                        'is_wajib' => $isWajib,
                        'urutan' => $order++,
                        'opsi' => $opsiValue,
                    ]);
                    $keepColumnIds[] = $existingCol->id;
                } else {
                    $newCol = $table->columns()->create([
                        'nama_kolom' => $colData['nama_kolom'],
                        'tipe' => $colData['tipe'],
                        'is_wajib' => $isWajib,
                        'urutan' => $order++,
                        'opsi' => $opsiValue,
                    ]);
                    $keepColumnIds[] = $newCol->id;
                }
            }

            // Hapus kolom yang dibuang admin
            $table->columns()->whereNotIn('id', $keepColumnIds)->delete();

            // Sinkronisasi dan sanitasi nilai dokumen lama dengan kolom baru
            $this->syncRowValuesAfterColumnChanges($table, $oldColumns, $request->columns);
        });

        return redirect()->route('tabel-user.index', ['tabel_id' => $table->id])
            ->with('success', 'Konfigurasi tabel "' . $table->nama . '" berhasil disimpan.');
    }

    /**
     * Sinkronisasi data baris dokumen ketika kolom diubah/ditukar/dihapus
     */
    protected function syncRowValuesAfterColumnChanges(DynamicTable $table, $oldColumns, array $requestColumns)
    {
        $rows = DynamicTableRow::where('dynamic_table_id', $table->id)->get();
        if ($rows->isEmpty()) {
            return;
        }

        // Mapping kolom baru berdasarkan ID yang dikirim
        $newColsById = [];
        foreach ($requestColumns as $nc) {
            if (!empty($nc['id'])) {
                $newColsById[$nc['id']] = $nc;
            }
        }

        // Deteksi perubahan tipe per kolom lama
        $typeChanges = [];
        foreach ($oldColumns as $oldId => $oldCol) {
            if (isset($newColsById[$oldId])) {
                $newTipe = $newColsById[$oldId]['tipe'];
                if ($oldCol->tipe !== $newTipe) {
                    $typeChanges[$oldId] = [
                        'old' => $oldCol->tipe,
                        'new' => $newTipe,
                    ];
                }
            }
        }

        // Deteksi jika ada pasangan kolom yang bertukar tipe/posisi
        $swappedPairs = [];
        $handledSwaps = [];
        foreach ($typeChanges as $idX => $changeX) {
            if (in_array($idX, $handledSwaps)) continue;
            foreach ($typeChanges as $idY => $changeY) {
                if ($idX === $idY || in_array($idY, $handledSwaps)) continue;
                if ($changeX['old'] === $changeY['new'] && $changeX['new'] === $changeY['old']) {
                    $swappedPairs[$idX] = $idY;
                    $swappedPairs[$idY] = $idX;
                    $handledSwaps[] = $idX;
                    $handledSwaps[] = $idY;
                    break;
                }
            }
        }

        // Kolom final yang tersimpan setelah update
        $finalColumns = $table->columns()->get()->keyBy('id');

        foreach ($rows as $row) {
            $values = $row->values ?? [];
            $newValues = [];

            // 1. Terapkan pertukaran nilai jika ada kolom yang bertukar posisi/tipe
            $processedSwaps = [];
            foreach ($swappedPairs as $fromId => $toId) {
                if (isset($processedSwaps[$fromId])) continue;
                $valFrom = $values[$fromId] ?? null;
                $valTo = $values[$toId] ?? null;
                $values[$fromId] = $valTo;
                $values[$toId] = $valFrom;
                $processedSwaps[$fromId] = true;
                $processedSwaps[$toId] = true;
            }

            // 2. Validasi & bersihkan nilai agar selalu sinkron dengan tipe kolom terbaru
            foreach ($finalColumns as $colId => $col) {
                $val = $values[$colId] ?? null;

                if ($val === null) {
                    $newValues[$colId] = null;
                    continue;
                }

                switch ($col->tipe) {
                    case 'upload_file':
                        // Harus berupa array berisi file_path
                        if (is_array($val) && !empty($val['file_path'])) {
                            $newValues[$colId] = $val;
                        } else {
                            $newValues[$colId] = null;
                        }
                        break;

                    case 'tanggal':
                        if (is_array($val)) {
                            $newValues[$colId] = null;
                        } elseif (is_string($val) && strtotime($val) !== false) {
                            $newValues[$colId] = date('Y-m-d', strtotime($val));
                        } else {
                            $newValues[$colId] = null;
                        }
                        break;

                    case 'angka':
                        if (is_array($val)) {
                            $newValues[$colId] = null;
                        } elseif (is_numeric($val)) {
                            $newValues[$colId] = $val;
                        } else {
                            $newValues[$colId] = null;
                        }
                        break;

                    case 'dropdown':
                        if (is_array($val)) {
                            $newValues[$colId] = null;
                        } else {
                            $newValues[$colId] = (string)$val;
                        }
                        break;

                    default: // teks, teks_panjang
                        if (is_array($val)) {
                            $newValues[$colId] = $val['original_name'] ?? null;
                        } else {
                            $newValues[$colId] = (string)$val;
                        }
                        break;
                }
            }

            $row->values = $newValues;
            $row->save();
        }
    }

    /**
     * Hapus tabel dinamis
     */
    public function destroy($id)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $table = DynamicTable::findOrFail($id);
        $nama = $table->nama;
        $table->delete();

        return redirect()->route('tabel-user.index')
            ->with('success', 'Tabel "' . $nama . '" berhasil dihapus.');
    }
}

