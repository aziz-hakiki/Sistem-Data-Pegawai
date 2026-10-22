<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Pegawai extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'nip',
        'nik',
        'id_bkn',
        'karpeg',
        'jk',
        'agama',
        'gol',
        'tmt_gol',
        'jabatan',
        'tmt_jabatan',
        'unit_kerja',
        'unit_kerja_id',
        'unit_kantor',
        'eselon_1',
        'status',
        'status_kepegawaian',
        'usia',
        'tingkat_pendidikan',
        'pendidikan',
        'institusi',
        'jurusan',
        'alamat',
        'email',
        'no_hp',
        'status_aktif',
        'foto',
    ];

    public function unitKerjaRelasi(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    /**
     * Scope filter pencarian dan kriteria
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        // 1. Pencarian teks nama, NIP, atau NIK
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // 2. Filter Unit Kerja
        if (!empty($filters['unit_kerja'])) {
            $query->where('unit_kerja', $filters['unit_kerja']);
        }

        // 3. Filter Golongan (IV, III, II, I, PPPK)
        if (!empty($filters['golongan'])) {
            $gol = $filters['golongan'];
            if ($gol === 'PPPK') {
                $query->whereIn('gol', ['I', 'III', 'V', 'VII', 'IX', 'X'])
                      ->orWhere('status', 'like', '%PPPK%');
            } else {
                $query->where('gol', 'like', "{$gol}/%");
            }
        }

        // 4. Filter Status Kepegawaian (PNS, PPPK, PARUH WAKTU)
        if (!empty($filters['status'])) {
            $query->where('status', 'like', "%{$filters['status']}%");
        }

        // 5. Filter Khusus Pensiun Segera (Usia >= 53 th)
        if (!empty($filters['pensiun']) && $filters['pensiun'] === '1') {
            $query->where('usia', '>=', 53);
        }

        return $query;
    }

    /**
     * Scope pegawai pensiun <= 5 tahun
     */
    public function scopePensiunSegera(Builder $query): Builder
    {
        return $query->where('usia', '>=', 53);
    }
}
