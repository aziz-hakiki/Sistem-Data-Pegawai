<?php

namespace App\Services;

use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;
use App\Models\DynamicTableRow;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DynamicDocumentService
{
    /**
     * Simpan atau perbarui satu baris dokumen berdasarkan pilihan Nama Dokumen.
     * Setiap Nama Dokumen pada tabel yang sama memiliki baris, deskripsi, dan berkas terpisah.
     */
    public function upsertDocumentRow(
        Request $request,
        DynamicTable $table,
        ?Pegawai $pegawai,
        ?User $ownerUser,
        bool $isAdminAction = false
    ): DynamicTableRow {
        $cols = $table->ensureCanonicalColumns();
        $namaCol = $cols['nama'];
        $deskripsiCol = $cols['deskripsi'];
        $fileCol = $cols['file'];

        $tableRows = $this->getRowsForOwner($table->id, $pegawai, $ownerUser);
        $targetRow = $this->resolveTargetRow($request, $tableRows, $namaCol->id);

        $allowedNames = $table->getDocumentNames();
        $currentRowName = ($targetRow && is_array($targetRow->values))
            ? trim((string) ($targetRow->values[$namaCol->id] ?? ''))
            : '';

        if ($currentRowName !== '' && !in_array($currentRowName, $allowedNames, true)) {
            $allowedNames[] = $currentRowName;
        }

        $namaInputKey = "kolom.{$namaCol->id}";
        $deskripsiInputKey = "kolom.{$deskripsiCol->id}";
        $fileInputKey = "kolom_file_{$fileCol->id}";

        $rules = [
            $namaInputKey => ['required', 'string', Rule::in($allowedNames)],
            $deskripsiInputKey => ['nullable', 'string', 'max:5000'],
        ];

        $messages = [
            "{$namaInputKey}.required" => 'Nama dokumen wajib dipilih.',
            "{$namaInputKey}.in" => 'Nama dokumen yang dipilih tidak valid untuk tabel ini.',
            "{$deskripsiInputKey}.max" => 'Deskripsi maksimal 5.000 karakter.',
            "{$fileInputKey}.mimes" => 'Format berkas harus PDF, JPG, PNG, DOC/DOCX, atau XLS/XLSX.',
            "{$fileInputKey}.max" => 'Ukuran berkas maksimal ' . DynamicTableColumn::MAX_FILE_SIZE_MB . ' MB.',
            "{$fileInputKey}.*.mimes" => 'Format berkas harus PDF, JPG, PNG, DOC/DOCX, atau XLS/XLSX.',
            "{$fileInputKey}.*.max" => 'Ukuran masing-masing berkas maksimal ' . DynamicTableColumn::MAX_FILE_SIZE_MB . ' MB.',
        ];

        if ($request->hasFile($fileInputKey)) {
            $fileRule = [
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                'max:' . DynamicTableColumn::MAX_FILE_SIZE_KB,
            ];

            if (is_array($request->file($fileInputKey))) {
                $rules["{$fileInputKey}.*"] = $fileRule;
            } else {
                $rules[$fileInputKey] = $fileRule;
            }
        }

        $request->validate($rules, $messages);

        $inputs = $request->input('kolom', []);
        $selectedNama = trim((string) ($inputs[$namaCol->id] ?? ''));
        $deskripsiValue = isset($inputs[$deskripsiCol->id]) && trim((string) $inputs[$deskripsiCol->id]) !== ''
            ? trim((string) $inputs[$deskripsiCol->id])
            : null;

        if (!$targetRow) {
            $targetRow = $this->findRowByNamaDokumen($tableRows, $namaCol->id, $selectedNama);
        }

        $removePathsRaw = $request->input("remove_files.{$fileCol->id}", []);
        $removePaths = is_array($removePathsRaw)
            ? array_values(array_filter(array_map('strval', $removePathsRaw)))
            : [];

        $keptFiles = [];

        if ($request->hasFile($fileInputKey)) {
            // 1 Nama Dokumen = 1 File: hapus berkas lama terlebih dahulu agar terganti bersih
            if ($targetRow && is_array($targetRow->values)) {
                foreach (DynamicTableRow::extractFilesList($targetRow->values[$fileCol->id] ?? null) as $item) {
                    Storage::disk('public')->delete($item['file_path']);
                }
            }

            $uploaded = $request->file($fileInputKey);
            $file = is_array($uploaded) ? reset($uploaded) : $uploaded;

            if ($file) {
                $sizeBytes = $file->getSize();
                $sizeFormatted = $sizeBytes >= 1048576
                    ? number_format($sizeBytes / 1048576, 1) . ' MB'
                    : number_format($sizeBytes / 1024, 0) . ' KB';

                $path = $file->store('dokumen', 'public');
                $keptFiles[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $sizeFormatted,
                ];
            }
        } elseif ($targetRow && is_array($targetRow->values)) {
            foreach (DynamicTableRow::extractFilesList($targetRow->values[$fileCol->id] ?? null) as $item) {
                if (in_array($item['file_path'], $removePaths, true)) {
                    Storage::disk('public')->delete($item['file_path']);
                } else {
                    $keptFiles[] = $item;
                }
            }
        }

        $newValues = [
            $namaCol->id => $selectedNama,
            $deskripsiCol->id => $deskripsiValue,
            $fileCol->id => DynamicTableRow::formatFilesValue($keptFiles),
        ];

        $collisionRow = $this->findRowByNamaDokumen($tableRows, $namaCol->id, $selectedNama);
        if ($targetRow && $collisionRow && $collisionRow->id !== $targetRow->id) {
            if (!empty($keptFiles)) {
                foreach (DynamicTableRow::extractFilesList($collisionRow->values[$fileCol->id] ?? null) as $oldCollisionFile) {
                    Storage::disk('public')->delete($oldCollisionFile['file_path']);
                }
            } else {
                $keptFiles = DynamicTableRow::extractFilesList($collisionRow->values[$fileCol->id] ?? null);
            }
            $newValues[$fileCol->id] = DynamicTableRow::formatFilesValue($keptFiles);
            $collisionRow->update(['values' => $newValues]);
            $targetRow->delete();
            return $collisionRow;
        }

        if ($targetRow) {
            $payload = ['values' => $newValues];
            if (!$isAdminAction) {
                $payload['status'] = 'terverifikasi';
            }
            $targetRow->update($payload);
            return $targetRow;
        }

        return DynamicTableRow::create([
            'dynamic_table_id' => $table->id,
            'user_id' => $pegawai && $pegawai->user ? $pegawai->user->id : $ownerUser?->id,
            'pegawai_id' => $pegawai?->id,
            'values' => $newValues,
            'status' => 'terverifikasi',
        ]);
    }

    /**
     * Ambil seluruh baris milik pegawai/user pada suatu tabel dinamis.
     */
    public function getRowsForOwner(int $tableId, ?Pegawai $pegawai, ?User $ownerUser): Collection
    {
        return DynamicTableRow::where('dynamic_table_id', $tableId)
            ->where(function ($q) use ($pegawai, $ownerUser) {
                if ($pegawai) {
                    $q->where('pegawai_id', $pegawai->id);
                    if ($pegawai->user) {
                        $q->orWhere('user_id', $pegawai->user->id);
                    }
                } elseif ($ownerUser) {
                    $q->where('user_id', $ownerUser->id);
                }
            })
            ->latest()
            ->get();
    }

    /**
     * Susun payload untuk UI modal Tambah/Edit serta hitung total berkas.
     */
    public function buildViewData(Collection $tables, Collection $rowsByTable): array
    {
        $totalFilesCount = 0;
        $tablePayloads = [];

        foreach ($tables as $t) {
            $namaCol = $t->getNamaDokumenColumn();
            $deskripsiCol = $t->getDeskripsiColumn();
            $fileCol = $t->getFileColumn();

            $tRows = $rowsByTable->get($t->id) ?? collect();
            $rowsByDoc = [];
            $firstDocName = '';

            foreach ($tRows as $r) {
                $vals = is_array($r->values) ? $r->values : [];
                $docName = $namaCol ? trim((string) ($vals[$namaCol->id] ?? '')) : '';
                $docDesc = $deskripsiCol ? (string) ($vals[$deskripsiCol->id] ?? '') : '';
                $rawFiles = $fileCol ? DynamicTableRow::extractFilesList($vals[$fileCol->id] ?? null) : [];

                $formattedFiles = [];
                foreach ($rawFiles as $item) {
                    $totalFilesCount++;
                    $formattedFiles[] = [
                        'original_name' => $item['original_name'] ?? basename($item['file_path']),
                        'file_path' => $item['file_path'],
                        'file_size' => $item['file_size'] ?? null,
                        'markedForDelete' => false,
                    ];
                }

                if ($docName !== '') {
                    if ($firstDocName === '') {
                        $firstDocName = $docName;
                    }
                    $rowsByDoc[$docName] = [
                        'row_id' => $r->id,
                        'nama_dokumen' => $docName,
                        'deskripsi' => $docDesc,
                        'files' => $formattedFiles,
                    ];
                }
            }

            $tablePayloads[$t->id] = [
                'table_id' => $t->id,
                'table_nama' => $t->nama,
                'nama_col_id' => $namaCol?->id,
                'deskripsi_col_id' => $deskripsiCol?->id,
                'file_col_id' => $fileCol?->id,
                'options' => $t->getDocumentNames(),
                'first_doc_name' => $firstDocName,
                'rows_by_doc' => $rowsByDoc,
            ];
        }

        return [
            'totalFilesCount' => $totalFilesCount,
            'tablePayloads' => $tablePayloads,
        ];
    }

    /**
     * Urutkan baris dokumen pada suatu tabel mengikuti urutan pilihan yang dibuat admin.
     */
    public function sortRowsByConfiguredOrder(DynamicTable $table, Collection $rows): Collection
    {
        $namaCol = $table->getNamaDokumenColumn();
        if (!$namaCol) {
            return $rows;
        }

        $orderIndex = array_flip($table->getDocumentNames());

        return $rows->sortBy(function ($row) use ($namaCol, $orderIndex) {
            $name = is_array($row->values) ? trim((string) ($row->values[$namaCol->id] ?? '')) : '';
            return $orderIndex[$name] ?? PHP_INT_MAX;
        })->values();
    }

    private function resolveTargetRow(Request $request, Collection $tableRows, int $namaColId): ?DynamicTableRow
    {
        if ($request->filled('row_id')) {
            $found = $tableRows->firstWhere('id', (int) $request->input('row_id'));
            if ($found) {
                return $found;
            }
        }

        $inputs = $request->input('kolom', []);
        $selectedNama = trim((string) ($inputs[$namaColId] ?? ''));
        if ($selectedNama === '') {
            return null;
        }

        return $this->findRowByNamaDokumen($tableRows, $namaColId, $selectedNama);
    }

    private function findRowByNamaDokumen(Collection $tableRows, int $namaColId, string $namaDokumen): ?DynamicTableRow
    {
        return $tableRows->first(function ($row) use ($namaColId, $namaDokumen) {
            if (!is_array($row->values)) {
                return false;
            }
            return trim((string) ($row->values[$namaColId] ?? '')) === $namaDokumen;
        });
    }
}
