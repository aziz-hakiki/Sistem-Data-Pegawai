<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class NotaDinas extends Model
{
    use HasFactory;

    protected $table = 'nota_dinas';

    public const STAGE_PENDING_STATUS = [
        1 => 'menunggu_kepala_tim',
        2 => 'menunggu_kepala_bagian',
        3 => 'menunggu_kepala_pusat',
    ];

    public const STAGE_ROLE_NAMES = [
        1 => 'Kepala Tim',
        2 => 'Kepala Bagian',
        3 => 'Kepala Pusat',
    ];

    protected $fillable = [
        'user_id',
        'pegawai_id',
        'nomor_nota',
        'hal',
        'kepada',
        'dari',
        'tanggal_nota',
        'unit_kerja',
        'file_path',
        'file_original_name',
        'file_size',
        'status',
        'current_stage',
        'tahap_1_status',
        'tahap_1_verifikator_id',
        'tahap_1_verifikator_nama',
        'tahap_1_at',
        'tahap_1_catatan',
        'tahap_2_status',
        'tahap_2_verifikator_id',
        'tahap_2_verifikator_nama',
        'tahap_2_at',
        'tahap_2_catatan',
        'tahap_3_status',
        'tahap_3_verifikator_id',
        'tahap_3_verifikator_nama',
        'tahap_3_at',
        'tahap_3_catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_nota' => 'date',
            'tahap_1_at' => 'datetime',
            'tahap_2_at' => 'datetime',
            'tahap_3_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function pegawaiDitugaskan(): HasMany
    {
        return $this->hasMany(NotaDinasPegawai::class, 'nota_dinas_id')->orderBy('urutan', 'asc');
    }

    /**
     * Ambil nama peran Verifikator Tahap 1..3 dari Data Master jabatan_unit_kerja (urutan 1..3),
     * dengan fallback ke STAGE_ROLE_NAMES jika Data Master belum terisi.
     */
    public static function stageRoleNames(): array
    {
        $names = self::STAGE_ROLE_NAMES;

        try {
            $rows = MasterData::where('kategori', 'jabatan_unit_kerja')
                ->whereIn('urutan', [1, 2, 3])
                ->orderBy('urutan', 'asc')
                ->orderBy('id', 'asc')
                ->get(['urutan', 'nama']);

            foreach ($rows as $row) {
                $stage = (int) $row->urutan;
                $label = trim((string) $row->nama);
                if (isset($names[$stage]) && $label !== '') {
                    $names[$stage] = $label;
                }
            }
        } catch (\Throwable $e) {
            // Fallback ke STAGE_ROLE_NAMES saat tabel belum tersedia.
        }

        return $names;
    }

    public static function stageRoleName(int $stage): string
    {
        return self::stageRoleNames()[$stage] ?? ('Tahap ' . $stage);
    }

    public static function formatStatusLabel(string $status, ?array $stageRoles = null): string
    {
        $roles = $stageRoles ?? self::stageRoleNames();

        return match ($status) {
            'menunggu_kepala_tim' => 'Menunggu ' . $roles[1],
            'menunggu_kepala_bagian' => 'Sudah di-TTD ' . $roles[1] . ' (Menunggu ' . $roles[2] . ')',
            'menunggu_kepala_pusat' => 'Sudah di-TTD ' . $roles[2] . ' (Menunggu ' . $roles[3] . ')',
            'selesai' => 'Sudah di-TTD ' . $roles[3] . ' / Selesai',
            'ditolak' => 'Ditolak / Perlu Revisi',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::formatStatusLabel((string) $this->status);
    }

    public function deleteStoredFile(): void
    {
        if (!empty($this->file_path) && Storage::disk('public')->exists($this->file_path)) {
            Storage::disk('public')->delete($this->file_path);
        }
    }

    /**
     * Format data untuk tabel dan modal Alpine di UI.
     */
    public function toFrontendPayload(?array $stageRoles = null): array
    {
        $roles = $stageRoles ?? self::stageRoleNames();

        $stages = [
            1 => ['peran' => $roles[1], 'status' => $this->tahap_1_status, 'verifikator' => $this->tahap_1_verifikator_nama, 'at' => $this->tahap_1_at, 'catatan' => $this->tahap_1_catatan],
            2 => ['peran' => $roles[2], 'status' => $this->tahap_2_status, 'verifikator' => $this->tahap_2_verifikator_nama, 'at' => $this->tahap_2_at, 'catatan' => $this->tahap_2_catatan],
            3 => ['peran' => $roles[3], 'status' => $this->tahap_3_status, 'verifikator' => $this->tahap_3_verifikator_nama, 'at' => $this->tahap_3_at, 'catatan' => $this->tahap_3_catatan],
        ];

        $riwayat = [];
        foreach ($stages as $num => $st) {
            $statusLabel = match ($st['status']) {
                'approved' => 'Sudah di-TTD',
                'rejected' => 'Ditolak / Perlu Revisi',
                'pending' => 'Menunggu Verifikasi',
                default => 'Belum Sampai Tahap Ini',
            };
            $riwayat[] = [
                'tahap' => $num,
                'peran' => $st['peran'],
                'status' => $st['status'] ?: 'waiting',
                'status_label' => $statusLabel,
                'verifikator' => $st['verifikator'] ?: '-',
                'waktu' => $st['at'] ? $st['at']->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-',
                'catatan' => $st['catatan'] ?: '',
            ];
        }

        $rejectedEntry = collect($riwayat)->firstWhere('status', 'rejected');

        return [
            'id' => $this->id,
            'nomor_nota' => $this->nomor_nota,
            'hal' => $this->hal,
            'kepada' => $this->kepada,
            'dari' => $this->dari,
            'tanggal_nota' => $this->tanggal_nota?->format('Y-m-d') ?? '',
            'tanggal_nota_label' => $this->tanggal_nota ? $this->tanggal_nota->translatedFormat('d F Y') : '-',
            'pengaju_nama' => $this->pegawai?->nama ?? $this->user?->name ?? '-',
            'pengaju_nip' => $this->pegawai?->nip ?? $this->user?->nip ?? '-',
            'uploaded_at' => $this->created_at ? $this->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-',
            'file_path' => $this->file_path,
            'file_url' => $this->file_path ? asset('storage/' . $this->file_path) : '',
            'file_name' => $this->file_original_name,
            'file_size' => $this->file_size ?: '',
            'status_code' => $this->status,
            'status_label' => self::formatStatusLabel((string) $this->status, $roles),
            'current_stage' => (int) $this->current_stage,
            'feedback_kepala_tim' => (string) ($this->tahap_1_catatan ?? ''),
            'feedback_terakhir' => $rejectedEntry
                ? ($rejectedEntry['peran'] . ': ' . ($rejectedEntry['catatan'] ?: 'Perlu revisi'))
                : (string) ($this->tahap_1_catatan ?? ''),
            'rejected_by_stage' => $rejectedEntry['tahap'] ?? null,
            'rejected_by_role' => $rejectedEntry['peran'] ?? '',
            'rejected_catatan' => $rejectedEntry['catatan'] ?? '',
            'pegawai_ditugaskan' => $this->pegawaiDitugaskan->map(fn (NotaDinasPegawai $p) => [
                'id' => $p->id,
                'pegawai_id' => $p->pegawai_id,
                'nama' => $p->nama,
                'nip' => $p->nip ?: '-',
                'sumber' => $p->sumber ?: 'master',
            ])->values()->toArray(),
            'riwayat' => $riwayat,
        ];
    }
}
