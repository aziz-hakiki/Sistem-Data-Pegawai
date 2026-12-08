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
     * Simpan atau perbarui dokumen berdasarkan pilihan Nama Dokumen.
     *
     * Pada mode bersama ($sharedAcrossEmployees = true):
     * - Unggahan baru milik pegawai aktif disimpan ke baris milik pegawai tersebut sendiri
     *   agar di Admin Verifikasi tetap tercatat terpisah sesuai penginputnya.
     * - Penghapusan berkas (remove_files) tetap dapat menghapus berkas yang tampil di portal bersama.
     */
    public function upsertDocumentRow(
        Request $request,
        DynamicTable $table,
        ?Pegawai $pegawai,
        ?User $ownerUser,
        bool $isAdminAction = false,
        bool $sharedAcrossEmployees = false
    ): ?DynamicTableRow {
        $cols = $table->ensureCanonicalColumns();
        $namaCol = $cols['nama'];
        $deskripsiCol = $cols['deskripsi'];
        $fileCol = $cols['file'];

        $allTableRows = $sharedAcrossEmployees
            ? $this->getRowsForTable($table->id)
            : $this->getRowsForOwner($table->id, $pegawai, $ownerUser);

        $targetRow = $this->resolveTargetRow($request, $allTableRows, $namaCol->id);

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

        $removePathsRaw = $request->input("remove_files.{$fileCol->id}", []);
        $removePaths = is_array($removePathsRaw)
            ? array_values(array_filter(array_map('strval', $removePathsRaw)))
            : [];

        if ($sharedAcrossEmployees) {
            return $this->upsertSharedForCurrentEmployee(
                $request,
                $table,
                $pegawai,
                $ownerUser,
                $allTableRows,
                $namaCol->id,
                $deskripsiCol->id,
                $fileCol->id,
                $selectedNama,
                $deskripsiValue,
                $fileInputKey,
                $removePaths
            );
        }

        if (!$targetRow) {
            $targetRow = $this->findRowByNamaDokumen($allTableRows, $namaCol->id, $selectedNama);
        }

        $keptFiles = $this->filterRemovedFiles(
            $targetRow && is_array($targetRow->values) ? ($targetRow->values[$fileCol->id] ?? null) : null,
            $removePaths
        );

        $keptFiles = array_merge($keptFiles, $this->storeUploadedFiles($request, $fileInputKey));

        $newValues = [
            $namaCol->id => $selectedNama,
            $deskripsiCol->id => $deskripsiValue,
            $fileCol->id => DynamicTableRow::formatFilesValue($keptFiles),
        ];

        $collisionRow = $this->findRowByNamaDokumen($allTableRows, $namaCol->id, $selectedNama);
        if ($targetRow && $collisionRow && $collisionRow->id !== $targetRow->id) {
            $mergedFiles = array_merge(
                DynamicTableRow::extractFilesList($collisionRow->values[$fileCol->id] ?? null),
                $keptFiles
            );
            $newValues[$fileCol->id] = DynamicTableRow::formatFilesValue($mergedFiles);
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
     * Simpan perubahan pada mode portal bersama:
     * berkas & deskripsi baru milik penginput tersimpan di baris milik pegawai tersebut sendiri,
     * sementara penghapusan berkas berlaku pada file mana pun yang tampil di dokumen bersama.
     */
    private function upsertSharedForCurrentEmployee(
        Request $request,
        DynamicTable $table,
        ?Pegawai $pegawai,
        ?User $ownerUser,
        Collection $allTableRows,
        int $namaColId,
        int $deskripsiColId,
        int $fileColId,
        string $selectedNama,
        ?string $deskripsiValue,
        string $fileInputKey,
        array $removePaths
    ): ?DynamicTableRow {
        $matchingRows = $allTableRows->filter(function ($row) use ($namaColId, $selectedNama) {
            return is_array($row->values) && trim((string) ($row->values[$namaColId] ?? '')) === $selectedNama;
        })->values();

        $latestSharedRow = $matchingRows->first();
        $prevSharedDeskripsi = $latestSharedRow && is_array($latestSharedRow->values)
            ? (isset($latestSharedRow->values[$deskripsiColId]) && trim((string) $latestSharedRow->values[$deskripsiColId]) !== ''
                ? trim((string) $latestSharedRow->values[$deskripsiColId])
                : null)
            : null;

        $ownerRow = $matchingRows->first(fn($row) => $this->isRowOwnedBy($row, $pegawai, $ownerUser));

        // Terapkan penghapusan file (remove_files) ke baris milik pegawai lain bila ada yang ditandai hapus
        if (!empty($removePaths)) {
            foreach ($matchingRows as $mRow) {
                if ($ownerRow && $mRow->id === $ownerRow->id) {
                    continue;
                }
                if (!is_array($mRow->values)) {
                    continue;
                }

                $origFiles = DynamicTableRow::extractFilesList($mRow->values[$fileColId] ?? null);
                $keptOtherFiles = $this->filterRemovedFiles($mRow->values[$fileColId] ?? null, $removePaths);

                if (count($keptOtherFiles) !== count($origFiles)) {
                    $otherDesc = isset($mRow->values[$deskripsiColId]) && trim((string) $mRow->values[$deskripsiColId]) !== ''
                        ? trim((string) $mRow->values[$deskripsiColId])
                        : null;

                    if (empty($keptOtherFiles) && $otherDesc === null) {
                        $mRow->delete();
                    } else {
                        $mVals = $mRow->values;
                        $mVals[$fileColId] = DynamicTableRow::formatFilesValue($keptOtherFiles);
                        $mRow->update(['values' => $mVals]);
                    }
                }
            }
        }

        $ownerFiles = $this->filterRemovedFiles(
            $ownerRow && is_array($ownerRow->values) ? ($ownerRow->values[$fileColId] ?? null) : null,
            $removePaths
        );
        $uploadedFiles = $this->storeUploadedFiles($request, $fileInputKey);
        $ownerFiles = array_merge($ownerFiles, $uploadedFiles);

        $hasNewUpload = !empty($uploadedFiles);
        $deskripsiChanged = $deskripsiValue !== $prevSharedDeskripsi;

        if ($ownerRow) {
            if (empty($ownerFiles) && $deskripsiValue === null) {
                $ownerRow->delete();
                return null;
            }

            $ownerRow->update([
                'values' => [
                    $namaColId => $selectedNama,
                    $deskripsiColId => $deskripsiValue,
                    $fileColId => DynamicTableRow::formatFilesValue($ownerFiles),
                ],
                'status' => 'terverifikasi',
            ]);
            $ownerRow->touch();

            return $ownerRow;
        }

        if ($hasNewUpload || ($deskripsiChanged && $deskripsiValue !== null)) {
            return DynamicTableRow::create([
                'dynamic_table_id' => $table->id,
                'user_id' => $pegawai && $pegawai->user ? $pegawai->user->id : $ownerUser?->id,
                'pegawai_id' => $pegawai?->id,
                'values' => [
                    $namaColId => $selectedNama,
                    $deskripsiColId => $deskripsiValue,
                    $fileColId => DynamicTableRow::formatFilesValue($ownerFiles),
                ],
                'status' => 'terverifikasi',
            ]);
        }

        // Jika pegawai lain hanya menghapus deskripsi tanpa mengunggah file baru
        if ($deskripsiChanged && $deskripsiValue === null && $latestSharedRow && $latestSharedRow->exists) {
            $latestVals = is_array($latestSharedRow->values) ? $latestSharedRow->values : [];
            $latestFiles = DynamicTableRow::extractFilesList($latestVals[$fileColId] ?? null);
            if (empty($latestFiles)) {
                $latestSharedRow->delete();
                return null;
            }
            $latestVals[$deskripsiColId] = null;
            $latestSharedRow->update(['values' => $latestVals]);
            return $latestSharedRow;
        }

        return $latestSharedRow && $latestSharedRow->exists ? $latestSharedRow : null;
    }

    /**
     * Ambil seluruh baris pada suatu tabel dinamis (lintas pegawai untuk mode data bersama).
     */
    public function getRowsForTable(int $tableId): Collection
    {
        return DynamicTableRow::where('dynamic_table_id', $tableId)
            ->latest('updated_at')
            ->latest('id')
            ->get();
    }

    /**
     * Gabungkan baris milik berbagai pegawai menjadi 1 entri bersama per Nama Dokumen
     * untuk tampilan Portal Pegawai (deskripsi terbaru + seluruh berkas yang diunggah).
     */
    public function mergeRowsForSharedPortal(
        DynamicTable $table,
        Collection $rows,
        ?Pegawai $currentPegawai = null,
        ?User $currentUser = null
    ): Collection {
        $namaCol = $table->getNamaDokumenColumn();
        $deskripsiCol = $table->getDeskripsiColumn();
        $fileCol = $table->getFileColumn();

        if (!$namaCol) {
            return $rows;
        }

        $grouped = [];
        foreach ($rows as $row) {
            $name = is_array($row->values) ? trim((string) ($row->values[$namaCol->id] ?? '')) : '';
            if ($name === '') {
                continue;
            }
            $grouped[$name][] = $row;
        }

        $merged = collect();
        foreach ($grouped as $docName => $docRows) {
            $rowsColl = collect($docRows);

            // Deskripsi diambil dari baris terakhir yang diperbarui
            $latestRow = $rowsColl->sort(function ($a, $b) {
                $timeCmp = ($b->updated_at?->timestamp ?? 0) <=> ($a->updated_at?->timestamp ?? 0);
                return $timeCmp !== 0 ? $timeCmp : ($b->id <=> $a->id);
            })->first();

            // Berkas digabung secara kronologis dari seluruh pengunggah
            $chronologicalRows = $rowsColl->sort(function ($a, $b) {
                $timeCmp = ($a->created_at?->timestamp ?? 0) <=> ($b->created_at?->timestamp ?? 0);
                return $timeCmp !== 0 ? $timeCmp : ($a->id <=> $b->id);
            });

            $combinedFiles = [];
            $seenPaths = [];
            foreach ($chronologicalRows as $r) {
                if (!$fileCol || !is_array($r->values)) {
                    continue;
                }
                foreach (DynamicTableRow::extractFilesList($r->values[$fileCol->id] ?? null) as $fileItem) {
                    $path = $fileItem['file_path'] ?? '';
                    if ($path !== '' && !isset($seenPaths[$path])) {
                        $seenPaths[$path] = true;
                        $combinedFiles[] = $fileItem;
                    }
                }
            }

            $ownerRow = $rowsColl->first(fn($r) => $this->isRowOwnedBy($r, $currentPegawai, $currentUser));
            $primaryRow = $ownerRow ?? $latestRow;

            $mergedRow = $primaryRow->replicate();
            $mergedRow->id = $primaryRow->id;
            $mergedRow->exists = true;
            $mergedRow->values = [
                $namaCol->id => $docName,
                $deskripsiCol?->id => ($deskripsiCol && is_array($latestRow->values)) ? ($latestRow->values[$deskripsiCol->id] ?? null) : null,
                $fileCol?->id => $fileCol ? DynamicTableRow::formatFilesValue($combinedFiles) : null,
            ];

            $merged->push($mergedRow);
        }

        return $merged;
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

    private function isRowOwnedBy(DynamicTableRow $row, ?Pegawai $pegawai, ?User $ownerUser): bool
    {
        if ($pegawai && $row->pegawai_id !== null && (int) $row->pegawai_id === (int) $pegawai->id) {
            return true;
        }

        if ($ownerUser && $row->user_id !== null && (int) $row->user_id === (int) $ownerUser->id) {
            return true;
        }

        if ($pegawai && $pegawai->user && $row->user_id !== null && (int) $row->user_id === (int) $pegawai->user->id) {
            return true;
        }

        return false;
    }

    private function filterRemovedFiles($rawValue, array $removePaths): array
    {
        $kept = [];
        foreach (DynamicTableRow::extractFilesList($rawValue) as $item) {
            if (in_array($item['file_path'], $removePaths, true)) {
                Storage::disk('public')->delete($item['file_path']);
            } else {
                $kept[] = $item;
            }
        }

        return $kept;
    }

    private function storeUploadedFiles(Request $request, string $fileInputKey): array
    {
        if (!$request->hasFile($fileInputKey)) {
            return [];
        }

        $uploaded = $request->file($fileInputKey);
        $fileList = is_array($uploaded) ? $uploaded : [$uploaded];
        $stored = [];

        foreach ($fileList as $file) {
            $sizeBytes = $file->getSize();
            $sizeFormatted = $sizeBytes >= 1048576
                ? number_format($sizeBytes / 1048576, 1) . ' MB'
                : number_format($sizeBytes / 1024, 0) . ' KB';

            $path = $file->store('dokumen', 'public');
            $stored[] = [
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_size' => $sizeFormatted,
            ];
        }

        return $stored;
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
