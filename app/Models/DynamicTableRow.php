<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DynamicTableRow extends Model
{
    use HasFactory;

    protected $fillable = [
        'dynamic_table_id',
        'user_id',
        'pegawai_id',
        'values',
        'status',
        'catatan',
    ];

    protected $casts = [
        'values' => 'array',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(DynamicTable::class, 'dynamic_table_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Normalisasi nilai kolom upload_file menjadi daftar item file.
     */
    public static function extractFilesList($value): array
    {
        if (!is_array($value)) {
            return [];
        }

        if (!empty($value['file_path'])) {
            return [$value];
        }

        $files = [];
        foreach ($value as $sub) {
            if (is_array($sub) && !empty($sub['file_path'])) {
                $files[] = $sub;
            }
        }

        return $files;
    }

    /**
     * Format daftar file untuk disimpan kembali ke kolom JSON values.
     */
    public static function formatFilesValue(array $files)
    {
        if (empty($files)) {
            return null;
        }

        $files = array_values($files);
        return count($files) === 1 ? $files[0] : $files;
    }

    /**
     * Ambil nama tampilan berkas (nama input kustom jika ada, atau nama asli file).
     */
    public static function resolveFileDisplayName(array $file): string
    {
        $customName = trim((string) ($file['custom_name'] ?? ''));
        if ($customName !== '') {
            return $customName;
        }

        $originalName = trim((string) ($file['original_name'] ?? ''));
        return $originalName !== '' ? $originalName : 'Lihat Berkas';
    }

    /**
     * Ambil daftar berkas untuk kolom tertentu pada baris ini.
     */
    public function getFilesForColumn(?int $colId): array
    {
        if (!$colId || !is_array($this->values)) {
            return [];
        }

        return self::extractFilesList($this->values[$colId] ?? null);
    }

    /**
     * Hapus semua berkas fisik yang tersimpan di disk public untuk baris ini.
     */
    public function deleteStoredFiles(): void
    {
        if (!is_array($this->values)) {
            return;
        }

        foreach ($this->values as $val) {
            foreach (self::extractFilesList($val) as $file) {
                Storage::disk('public')->delete($file['file_path']);
            }
        }
    }
}
