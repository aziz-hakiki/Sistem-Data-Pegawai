<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DynamicTableColumn extends Model
{
    use HasFactory;

    public const MAX_FILE_SIZE_MB = 10;
    public const MAX_FILE_SIZE_KB = 10240;

    protected $fillable = [
        'dynamic_table_id',
        'nama_kolom',
        'tipe',
        'is_wajib',
        'urutan',
        'opsi',
    ];

    protected $casts = [
        'is_wajib' => 'boolean',
        'urutan' => 'integer',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(DynamicTable::class, 'dynamic_table_id');
    }

    /**
     * Parse opsi kolom dropdown (mendukung JSON array maupun format lama dipisah koma).
     */
    public static function parseOptions(?string $raw): array
    {
        if ($raw === null) {
            return [];
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return self::normalizeOptions($decoded);
            }
        }

        return self::normalizeOptions(explode(',', $trimmed));
    }

    /**
     * Normalisasi dan encode daftar nama dokumen ke JSON string.
     */
    public static function encodeOptions(array $options): string
    {
        return json_encode(self::normalizeOptions($options), JSON_UNESCAPED_UNICODE);
    }

    /**
     * Bersihkan whitespace, buang entri kosong, dan hapus duplikat dengan urutan tetap.
     */
    public static function normalizeOptions(array $options): array
    {
        $clean = [];
        $seen = [];

        foreach ($options as $opt) {
            if (!is_string($opt) && !is_numeric($opt)) {
                continue;
            }
            $val = trim((string) $opt);
            if ($val === '' || isset($seen[$val])) {
                continue;
            }
            $seen[$val] = true;
            $clean[] = $val;
        }

        return $clean;
    }

    public function optionsList(): array
    {
        return self::parseOptions($this->opsi);
    }
}
