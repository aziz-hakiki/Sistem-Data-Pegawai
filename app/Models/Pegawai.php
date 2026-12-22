<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
        'jabatan_unit_kerja',
        'unit_kantor',
        'eselon_1',
        'status',
        'status_kepegawaian',
        'usia',
        'tingkat_pendidikan',
        'institusi',
        'jurusan',
        'alamat',
        'email',
        'no_hp',
        'status_aktif',
    ];

    protected $appends = [
        'pendidikan',
        'jenis',
    ];

    /**
     * Accessor dinamis untuk jenis (alias dari status PNS/PPPK)
     */
    public function getJenisAttribute(): ?string
    {
        return $this->status;
    }

    /**
     * Accessor dinamis untuk pendidikan (kombinasi tingkat pendidikan dan jurusan)
     */
    public function getPendidikanAttribute(): string
    {
        if (!empty($this->tingkat_pendidikan) && !empty($this->jurusan)) {
            return "{$this->tingkat_pendidikan} - {$this->jurusan}";
        }
        return (string) ($this->tingkat_pendidikan ?: ($this->jurusan ?: '-'));
    }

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

    /**
     * Relasi ke akun user pegawai
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    /**
     * Relasi ke pengajuan dokumen dinamis
     */
    public function dynamicTableRows(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DynamicTableRow::class, 'pegawai_id');
    }

    /**
     * Pemetaan jabatan_unit_kerja ke tahap verifikasi Nota Dinas (1, 2, 3)
     * mengikuti Urutan 1..3 pada Data Master kategori jabatan_unit_kerja.
     */
    public function getVerifierStage(): ?int
    {
        $jabatan = strtolower(trim((string) $this->jabatan_unit_kerja));
        if ($jabatan === '') {
            return null;
        }

        $configuredStages = [];
        try {
            $masterRows = MasterData::where('kategori', 'jabatan_unit_kerja')
                ->whereIn('urutan', [1, 2, 3])
                ->orderBy('urutan', 'asc')
                ->orderBy('id', 'asc')
                ->get(['urutan', 'nama']);

            foreach ($masterRows as $row) {
                $stage = (int) $row->urutan;
                $configuredStages[] = $stage;
                if (strtolower(trim((string) $row->nama)) === $jabatan) {
                    return $stage;
                }
            }
        } catch (\Throwable $e) {
            $configuredStages = [];
        }

        $fallbackStage = match ($jabatan) {
            'kepala tim' => 1,
            'kepala bagian' => 2,
            'kepala pusat' => 3,
            default => null,
        };

        // Hanya gunakan fallback default bila urutan tahap tsb belum didefinisikan di Data Master
        if ($fallbackStage !== null && !in_array($fallbackStage, $configuredStages, true)) {
            return $fallbackStage;
        }

        return null;
    }

    public function isNotaDinasVerifier(): bool
    {
        return $this->getVerifierStage() !== null;
    }

    /**
     * Format Pangkat & Golongan sesuai format resmi Surat Tugas (mis. "Penata Muda (III/a)").
     */
    public static function formatPangkatGol(?string $gol, ?string $status = null): string
    {
        $cleanGol = trim((string) $gol);
        if ($cleanGol === '' || $cleanGol === '-') {
            $cleanStatus = trim((string) $status);
            return $cleanStatus !== '' ? $cleanStatus : '-';
        }

        $pnsMap = [
            'I/a' => 'Juru Muda',
            'I/b' => 'Juru Muda Tk. I',
            'I/c' => 'Juru',
            'I/d' => 'Juru Tk. I',
            'II/a' => 'Pengatur Muda',
            'II/b' => 'Pengatur Muda Tk. I',
            'II/c' => 'Pengatur',
            'II/d' => 'Pengatur Tk. I',
            'III/a' => 'Penata Muda',
            'III/b' => 'Penata Muda Tk. I',
            'III/c' => 'Penata',
            'III/d' => 'Penata Tk. I',
            'IV/a' => 'Pembina',
            'IV/b' => 'Pembina Tk. I',
            'IV/c' => 'Pembina Utama Muda',
            'IV/d' => 'Pembina Utama Madya',
            'IV/e' => 'Pembina Utama',
        ];

        foreach ($pnsMap as $code => $pangkat) {
            if (strcasecmp($cleanGol, $code) === 0) {
                return "{$pangkat} ({$code})";
            }
        }

        if (strcasecmp($cleanGol, 'PPPK') === 0) {
            $cleanStatus = trim((string) $status);
            return $cleanStatus !== '' ? $cleanStatus : 'PPPK';
        }

        if (preg_match('/^(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII|XIII|XIV|XV|XVI|XVII)$/i', $cleanGol)) {
            $roman = strtoupper($cleanGol);
            return "PPPK (Gol. {$roman})";
        }

        return $cleanGol;
    }
}
