<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaDinasPegawai extends Model
{
    use HasFactory;

    protected $table = 'nota_dinas_pegawais';

    protected $fillable = [
        'nota_dinas_id',
        'pegawai_id',
        'nama',
        'nip',
        'sumber',
        'urutan',
    ];

    public function notaDinas(): BelongsTo
    {
        return $this->belongsTo(NotaDinas::class, 'nota_dinas_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}
