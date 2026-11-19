<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DynamicTableColumn extends Model
{
    use HasFactory;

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
}

