<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DynamicTable extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'slug',
        'deskripsi',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    public function columns(): HasMany
    {
        return $this->hasMany(DynamicTableColumn::class, 'dynamic_table_id')->orderBy('urutan', 'asc');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(DynamicTableRow::class, 'dynamic_table_id')->latest();
    }

    public static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if (empty($model->slug) || $model->isDirty('nama')) {
                $baseSlug = Str::slug($model->nama);
                $slug = $baseSlug;
                $count = 1;
                while (static::where('slug', $slug)->where('id', '!=', $model->id)->exists()) {
                    $slug = $baseSlug . '-' . $count++;
                }
                $model->slug = $slug;
            }
        });
    }

    /**
     * Ambil kolom utama "Nama Dokumen" (dropdown).
     */
    public function getNamaDokumenColumn(): ?DynamicTableColumn
    {
        $cols = $this->relationLoaded('columns') ? $this->columns : $this->columns()->get();

        return $cols->first(fn($c) => in_array(strtolower(trim($c->nama_kolom)), ['nama dokumen', 'nama_dokumen', 'jenis dokumen', 'nama']))
            ?? $cols->first(fn($c) => $c->tipe === 'dropdown')
            ?? $cols->first(fn($c) => !in_array(strtolower(trim($c->nama_kolom)), ['deskripsi', 'keterangan', 'file']) && $c->tipe !== 'upload_file');
    }

    /**
     * Ambil kolom statik "Deskripsi" (teks_panjang).
     */
    public function getDeskripsiColumn(): ?DynamicTableColumn
    {
        $cols = $this->relationLoaded('columns') ? $this->columns : $this->columns()->get();

        return $cols->first(fn($c) => in_array(strtolower(trim($c->nama_kolom)), ['deskripsi', 'keterangan']))
            ?? $cols->first(fn($c) => $c->tipe === 'teks_panjang');
    }

    /**
     * Ambil kolom statik "File" (upload_file, maks 10 MB).
     */
    public function getFileColumn(): ?DynamicTableColumn
    {
        $cols = $this->relationLoaded('columns') ? $this->columns : $this->columns()->get();

        return $cols->first(fn($c) => strtolower(trim($c->nama_kolom)) === 'file')
            ?? $cols->first(fn($c) => $c->tipe === 'upload_file');
    }

    /**
     * Daftar opsi Nama Dokumen yang dikonfigurasi admin untuk dropdown pegawai.
     */
    public function getDocumentNames(): array
    {
        $col = $this->getNamaDokumenColumn();
        return $col ? $col->optionsList() : [];
    }

    /**
     * Pastikan 3 kolom kanonik tersedia tanpa menulis ulang ke DB jika sudah sesuai.
     */
    public function ensureCanonicalColumns(): array
    {
        $namaCol = $this->getNamaDokumenColumn();
        $deskripsiCol = $this->getDeskripsiColumn();
        $fileCol = $this->getFileColumn();

        if (
            $namaCol && $deskripsiCol && $fileCol
            && $namaCol->id !== $deskripsiCol->id
            && $fileCol->id !== $namaCol->id
            && $fileCol->id !== $deskripsiCol->id
            && $namaCol->tipe === 'dropdown'
            && $deskripsiCol->tipe === 'teks_panjang'
            && $fileCol->tipe === 'upload_file'
            && (string) $fileCol->opsi === (string) DynamicTableColumn::MAX_FILE_SIZE_MB
        ) {
            return [
                'nama' => $namaCol,
                'deskripsi' => $deskripsiCol,
                'file' => $fileCol,
            ];
        }

        return $this->syncCanonicalColumns($this->getDocumentNames());
    }

    /**
     * Sinkronkan 3 kolom kanonik:
     * 1. Nama Dokumen (dropdown dinamis dari input admin)
     * 2. Deskripsi (teks_panjang statik)
     * 3. File (upload_file statik, maks 10 MB)
     *
     * Mempertahankan ID kolom lama jika sudah ada agar data baris lama tetap cocok.
     */
    public function syncCanonicalColumns(array $documentNames, array $renameMap = []): array
    {
        $existingCols = $this->columns()->get();
        $namaCol = $this->getNamaDokumenColumn();
        $deskripsiCol = $this->getDeskripsiColumn();
        $fileCol = $this->getFileColumn();

        // Hindari bentrok referensi antar kolom jika ada tabel lama dengan nama kolom tak standar
        if ($deskripsiCol && $namaCol && $deskripsiCol->id === $namaCol->id) {
            $deskripsiCol = null;
        }
        if ($fileCol && (($namaCol && $fileCol->id === $namaCol->id) || ($deskripsiCol && $fileCol->id === $deskripsiCol->id))) {
            $fileCol = null;
        }

        $cleanNames = DynamicTableColumn::normalizeOptions($documentNames);
        $encodedNames = DynamicTableColumn::encodeOptions($cleanNames);

        if ($namaCol) {
            $namaCol->update([
                'nama_kolom' => 'Nama Dokumen',
                'tipe' => 'dropdown',
                'is_wajib' => true,
                'urutan' => 1,
                'opsi' => $encodedNames,
            ]);
        } else {
            $namaCol = $this->columns()->create([
                'nama_kolom' => 'Nama Dokumen',
                'tipe' => 'dropdown',
                'is_wajib' => true,
                'urutan' => 1,
                'opsi' => $encodedNames,
            ]);
        }

        if ($deskripsiCol) {
            $deskripsiCol->update([
                'nama_kolom' => 'Deskripsi',
                'tipe' => 'teks_panjang',
                'is_wajib' => false,
                'urutan' => 2,
                'opsi' => null,
            ]);
        } else {
            $deskripsiCol = $this->columns()->create([
                'nama_kolom' => 'Deskripsi',
                'tipe' => 'teks_panjang',
                'is_wajib' => false,
                'urutan' => 2,
                'opsi' => null,
            ]);
        }

        if ($fileCol) {
            $fileCol->update([
                'nama_kolom' => 'File',
                'tipe' => 'upload_file',
                'is_wajib' => false,
                'urutan' => 3,
                'opsi' => (string) DynamicTableColumn::MAX_FILE_SIZE_MB,
            ]);
        } else {
            $fileCol = $this->columns()->create([
                'nama_kolom' => 'File',
                'tipe' => 'upload_file',
                'is_wajib' => false,
                'urutan' => 3,
                'opsi' => (string) DynamicTableColumn::MAX_FILE_SIZE_MB,
            ]);
        }

        $keepIds = [$namaCol->id, $deskripsiCol->id, $fileCol->id];
        $extraCols = $existingCols->whereNotIn('id', $keepIds);

        // Hapus kolom tambahan non-kanonik (jika tabel berasal dari format lama)
        if ($extraCols->isNotEmpty()) {
            $this->columns()->whereNotIn('id', $keepIds)->delete();
        }

        // Terapkan pembaruan nama dokumen pada baris yang sudah ada bila admin mengubah nama item
        if (!empty($renameMap) || $extraCols->isNotEmpty()) {
            $rows = DynamicTableRow::where('dynamic_table_id', $this->id)->get();
            foreach ($rows as $row) {
                $values = is_array($row->values) ? $row->values : [];
                $newValues = [
                    $namaCol->id => $values[$namaCol->id] ?? null,
                    $deskripsiCol->id => $values[$deskripsiCol->id] ?? null,
                    $fileCol->id => $values[$fileCol->id] ?? null,
                ];

                $curNama = $newValues[$namaCol->id];
                if (is_string($curNama) && isset($renameMap[$curNama])) {
                    $newValues[$namaCol->id] = $renameMap[$curNama];
                }

                // Jika sebelumnya deskripsi kosong dan ada nilai teks di kolom lama yang terhapus, gabungkan sebagai fallback aman
                if (($newValues[$deskripsiCol->id] === null || $newValues[$deskripsiCol->id] === '') && $extraCols->isNotEmpty()) {
                    $extrasText = [];
                    foreach ($extraCols as $ex) {
                        $ev = $values[$ex->id] ?? null;
                        if ($ev !== null && $ev !== '' && !is_array($ev)) {
                            $extrasText[] = $ex->nama_kolom . ': ' . $ev;
                        }
                    }
                    if (!empty($extrasText)) {
                        $newValues[$deskripsiCol->id] = implode("\n", $extrasText);
                    }
                }

                $row->values = $newValues;
                $row->save();
            }
        }

        $this->load('columns');

        return [
            'nama' => $namaCol,
            'deskripsi' => $deskripsiCol,
            'file' => $fileCol,
        ];
    }
}
