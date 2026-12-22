<?php

namespace App\Http\Controllers;

use App\Models\NotaDinas;
use App\Models\NotaDinasPegawai;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NotaDinasController extends Controller
{
    private const MAX_FILE_MB = 10;

    // Ukuran Kertas F4 / Folio Indonesia (215mm x 330mm dalam satuan point PDF)
    private const F4_PAPER = [0, 0, 609.45, 935.43];

    // Lokasi penyimpanan Template Kop Surat PDF (disk public)
    private const KOP_CONFIG_PATH = 'kop-surat/config.json';
    private const KOP_PDF_PATH = 'kop-surat/template-kop.pdf';
    private const KOP_BG_PATH = 'kop-surat/template-kop-bg.jpg';
    private const DEFAULT_CONTENT_TOP_MM = 44;
    private const DEFAULT_CONTENT_BOTTOM_MM = 22;

    /**
     * Halaman Portal Pegawai -> Persuratan -> Nota Dinas
     */
    public function portalIndex()
    {
        return $this->renderNotaDinasIndex(false);
    }

    /**
     * Halaman Admin -> Persuratan -> Nota Dinas (Monitoring Seluruh Pengajuan Pegawai)
     */
    public function adminIndex()
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan. Menu ini khusus Administrator.');
        }

        return $this->renderNotaDinasIndex(true);
    }

    private function renderNotaDinasIndex(bool $isAdminView)
    {
        $user = Auth::user();
        $pegawai = $this->resolveCurrentPegawai();

        $masterPegawais = Pegawai::orderBy('nama', 'asc')
            ->get(['id', 'nama', 'nip', 'jabatan', 'unit_kerja'])
            ->map(fn (Pegawai $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'nip' => $p->nip ?: '-',
                'jabatan' => $p->jabatan ?: '-',
                'unit_kerja' => $p->unit_kerja ?: '-',
            ])
            ->values()
            ->toArray();

        $query = NotaDinas::with(['pegawaiDitugaskan.pegawai', 'pegawai', 'user'])
            ->latest('id');

        if (!$user->isAdmin()) {
            $query->where(function ($q) use ($user, $pegawai) {
                $q->where('user_id', $user->id);
                if ($pegawai) {
                    $q->orWhere('pegawai_id', $pegawai->id);
                }
            });
        }

        $stageRoles = NotaDinas::stageRoleNames();
        $submissions = $query->get()
            ->map(fn (NotaDinas $nd) => $nd->toFrontendPayload($stageRoles))
            ->values()
            ->toArray();

        return view('portal.nota-dinas', [
            'user' => $user,
            'pegawai' => $pegawai,
            'masterPegawais' => $masterPegawais,
            'submissions' => $submissions,
            'maxFileMb' => self::MAX_FILE_MB,
            'isAdminView' => $isAdminView,
            'stageRoles' => $stageRoles,
            'kopTemplate' => $this->getKopTemplateInfo(),
        ]);
    }

    /**
     * Simpan Pengajuan Nota Dinas beserta file dan daftar pegawai ditugaskan.
     */
    public function store(Request $request)
    {
        $this->ensureAdminRouteAuthorized($request);

        $user = Auth::user();
        $pegawai = $this->resolveCurrentPegawai();

        [$validated, $pegawaiIds, $pegawaiMap] = $this->validateNotaDinasPayload($request, true);

        $file = $request->file('file_nota');
        $storedPath = $file->store('nota-dinas', 'public');
        $originalName = $file->getClientOriginalName();
        $fileSize = $this->formatFileSize((int) $file->getSize());

        $nomorNota = trim((string) ($validated['nomor_nota'] ?? '')) ?: null;

        try {
            DB::transaction(function () use ($validated, $nomorNota, $pegawaiIds, $pegawaiMap, $user, $pegawai, $storedPath, $originalName, $fileSize) {
                $notaDinas = NotaDinas::create([
                    'user_id' => $user->id,
                    'pegawai_id' => $pegawai?->id,
                    'nomor_nota' => $nomorNota,
                    'hal' => trim($validated['hal']),
                    'kepada' => trim((string) ($validated['kepada'] ?? '')) ?: null,
                    'dari' => trim((string) ($validated['dari'] ?? '')) ?: null,
                    'tanggal_nota' => $validated['tanggal_nota'],
                    'lokasi_dinas' => trim($validated['lokasi_dinas']),
                    'keperluan' => trim($validated['keperluan']),
                    'berkendara' => $validated['berkendara'],
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'unit_kerja' => $pegawai?->unit_kerja,
                    'file_path' => $storedPath,
                    'file_original_name' => $originalName,
                    'file_size' => $fileSize,
                    'status' => NotaDinas::STAGE_PENDING_STATUS[1],
                    'current_stage' => 1,
                    'tahap_1_status' => 'pending',
                    'tahap_2_status' => 'waiting',
                    'tahap_3_status' => 'waiting',
                ]);

                $this->syncPegawaiDitugaskan($notaDinas, $pegawaiIds, $pegawaiMap);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPath);
            throw $e;
        }

        $label = $nomorNota ?: trim($validated['hal']);

        return redirect()->route($this->redirectRouteFor($request))
            ->with('success', 'Pengajuan Surat Tugas "' . $label . '" berhasil disimpan dan dikirim ke antrean ' . NotaDinas::stageRoleName(1) . '.');
    }

    /**
     * Revisi Pengajuan Nota Dinas dan kirim ulang ke Tahap 1 (Kepala Tim).
     */
    public function update(Request $request, $id)
    {
        $this->ensureAdminRouteAuthorized($request);

        $user = Auth::user();
        $pegawai = $this->resolveCurrentPegawai();
        $notaDinas = NotaDinas::findOrFail($id);

        if (!$this->canModifyNotaDinas($notaDinas, $user, $pegawai)) {
            abort(403, 'Anda tidak memiliki akses untuk merevisi pengajuan ini.');
        }

        if (!$user->isAdmin() && !in_array($notaDinas->status, ['ditolak', NotaDinas::STAGE_PENDING_STATUS[1]], true)) {
            return back()->with('error', 'Nota Dinas hanya dapat direvisi jika dikembalikan atau belum diverifikasi.');
        }

        [$validated, $pegawaiIds, $pegawaiMap] = $this->validateNotaDinasPayload($request, false);

        $oldFilePath = $notaDinas->file_path;
        $newStoredPath = null;
        $newOriginalName = $notaDinas->file_original_name;
        $newFileSize = $notaDinas->file_size;

        if ($request->hasFile('file_nota')) {
            $file = $request->file('file_nota');
            $newStoredPath = $file->store('nota-dinas', 'public');
            $newOriginalName = $file->getClientOriginalName();
            $newFileSize = $this->formatFileSize((int) $file->getSize());
        }

        $nomorNota = trim((string) ($validated['nomor_nota'] ?? '')) ?: null;

        try {
            DB::transaction(function () use ($notaDinas, $validated, $nomorNota, $pegawaiIds, $pegawaiMap, $newStoredPath, $newOriginalName, $newFileSize) {
                $notaDinas->update([
                    'nomor_nota' => $nomorNota,
                    'hal' => trim($validated['hal']),
                    'kepada' => trim((string) ($validated['kepada'] ?? '')) ?: null,
                    'dari' => trim((string) ($validated['dari'] ?? '')) ?: null,
                    'tanggal_nota' => $validated['tanggal_nota'],
                    'lokasi_dinas' => trim($validated['lokasi_dinas']),
                    'keperluan' => trim($validated['keperluan']),
                    'berkendara' => $validated['berkendara'],
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'file_path' => $newStoredPath ?? $notaDinas->file_path,
                    'file_original_name' => $newOriginalName,
                    'file_size' => $newFileSize,
                    'status' => NotaDinas::STAGE_PENDING_STATUS[1],
                    'current_stage' => 1,
                    'tahap_1_status' => 'pending',
                    'tahap_1_verifikator_id' => null,
                    'tahap_1_verifikator_nama' => null,
                    'tahap_1_at' => null,
                    'tahap_1_catatan' => null,
                    'tahap_2_status' => 'waiting',
                    'tahap_2_verifikator_id' => null,
                    'tahap_2_verifikator_nama' => null,
                    'tahap_2_at' => null,
                    'tahap_2_catatan' => null,
                    'tahap_3_status' => 'waiting',
                    'tahap_3_verifikator_id' => null,
                    'tahap_3_verifikator_nama' => null,
                    'tahap_3_at' => null,
                    'tahap_3_catatan' => null,
                ]);

                $notaDinas->pegawaiDitugaskan()->delete();
                $this->syncPegawaiDitugaskan($notaDinas, $pegawaiIds, $pegawaiMap);
            });
        } catch (\Throwable $e) {
            if ($newStoredPath) {
                Storage::disk('public')->delete($newStoredPath);
            }
            throw $e;
        }

        if ($newStoredPath && $oldFilePath && $oldFilePath !== $newStoredPath) {
            Storage::disk('public')->delete($oldFilePath);
        }

        $label = $nomorNota ?: trim($validated['hal']);

        return redirect()->route($this->redirectRouteFor($request))
            ->with('success', 'Revisi Surat Tugas "' . $label . '" berhasil dikirim ulang ke Tahap 1 (' . NotaDinas::stageRoleName(1) . ').');
    }

    /**
     * Hapus pengajuan Nota Dinas yang masih menunggu tahap awal atau perlu revisi (Admin bebas hapus).
     */
    public function destroy(Request $request, $id)
    {
        $this->ensureAdminRouteAuthorized($request);

        $user = Auth::user();
        $pegawai = $this->resolveCurrentPegawai();
        $notaDinas = NotaDinas::findOrFail($id);

        if (!$this->canModifyNotaDinas($notaDinas, $user, $pegawai)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus pengajuan ini.');
        }

        if (!$user->isAdmin() && !in_array($notaDinas->status, [NotaDinas::STAGE_PENDING_STATUS[1], 'ditolak'], true)) {
            return back()->with('error', 'Nota Dinas yang sudah diverifikasi pejabat tidak dapat dihapus.');
        }

        $label = $notaDinas->nomor_nota ?: $notaDinas->hal;
        $notaDinas->deleteStoredFile();
        $notaDinas->delete();

        return redirect()->route($this->redirectRouteFor($request))
            ->with('success', 'Pengajuan Surat Tugas "' . $label . '" berhasil dihapus.');
    }

    /**
     * Halaman Submenu Persuratan -> Verifikasi (Verifikator Tahap 1, 2, 3 sesuai Urutan Data Master)
     */
    public function verifikasiIndex()
    {
        $pegawai = $this->resolveCurrentPegawai();
        $stage = $pegawai?->getVerifierStage();
        $stageRoles = NotaDinas::stageRoleNames();

        if (!$stage) {
            abort(403, 'Menu Verifikasi hanya dapat diakses oleh verifikator unit kerja (' . implode(', ', $stageRoles) . ').');
        }

        $pendingStatus = NotaDinas::STAGE_PENDING_STATUS[$stage];
        $roleLabel = $stageRoles[$stage];
        $stageStatusCol = "tahap_{$stage}_status";
        $stageAtCol = "tahap_{$stage}_at";

        $pendingItems = NotaDinas::with(['pegawaiDitugaskan.pegawai', 'pegawai', 'user'])
            ->where('status', $pendingStatus)
            ->latest('id')
            ->get()
            ->map(fn (NotaDinas $nd) => $nd->toFrontendPayload($stageRoles))
            ->values()
            ->toArray();

        $historyItems = NotaDinas::with(['pegawaiDitugaskan.pegawai', 'pegawai', 'user'])
            ->whereIn($stageStatusCol, ['approved', 'rejected'])
            ->orderByDesc($stageAtCol)
            ->latest('id')
            ->get()
            ->map(fn (NotaDinas $nd) => $nd->toFrontendPayload($stageRoles))
            ->values()
            ->toArray();

        return view('portal.verifikasi-nota-dinas', [
            'pegawai' => $pegawai,
            'stage' => $stage,
            'roleLabel' => $roleLabel,
            'stageRoles' => $stageRoles,
            'pendingItems' => $pendingItems,
            'historyItems' => $historyItems,
        ]);
    }

    /**
     * Proses Keputusan Verifikasi (Setujui/Teruskan atau Tolak dengan Feedback).
     */
    public function verifikasiProcess(Request $request, $id)
    {
        $pegawai = $this->resolveCurrentPegawai();
        $stage = $pegawai?->getVerifierStage();
        $stageRoles = NotaDinas::stageRoleNames();

        if (!$stage) {
            abort(403, 'Hanya verifikator unit kerja (' . implode(', ', $stageRoles) . ') yang dapat memverifikasi Nota Dinas.');
        }

        $notaDinas = NotaDinas::findOrFail($id);
        $expectedStatus = NotaDinas::STAGE_PENDING_STATUS[$stage];

        $notaLabel = $notaDinas->nomor_nota ?: $notaDinas->hal;

        if ($notaDinas->status !== $expectedStatus) {
            return redirect()->route('portal.nota-dinas.verifikasi')
                ->with('error', 'Pengajuan "' . $notaLabel . '" tidak sedang menunggu verifikasi pada tahap Anda.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', 'in:approve,reject'],
            'catatan' => ['required_if:keputusan,reject', 'nullable', 'string', 'max:1000'],
        ], [
            'keputusan.required' => 'Pilih keputusan verifikasi.',
            'catatan.required_if' => 'Feedback / catatan perbaikan wajib diisi jika pengajuan dikembalikan untuk revisi.',
            'catatan.max' => 'Feedback maksimal 1.000 karakter.',
        ]);

        $catatan = trim((string) ($validated['catatan'] ?? ''));
        $catatan = $catatan !== '' ? $catatan : null;

        $updateData = [
            "tahap_{$stage}_verifikator_id" => $pegawai->id,
            "tahap_{$stage}_verifikator_nama" => $pegawai->nama,
            "tahap_{$stage}_at" => now(),
            "tahap_{$stage}_catatan" => $catatan,
        ];

        if ($validated['keputusan'] === 'approve') {
            $updateData["tahap_{$stage}_status"] = 'approved';

            if ($stage === 1) {
                $updateData['status'] = NotaDinas::STAGE_PENDING_STATUS[2];
                $updateData['current_stage'] = 2;
                $updateData['tahap_2_status'] = 'pending';
                $msg = 'Pengajuan "' . $notaLabel . '" disetujui ' . $stageRoles[1] . ' dan diteruskan ke ' . $stageRoles[2] . '.';
            } elseif ($stage === 2) {
                $updateData['status'] = NotaDinas::STAGE_PENDING_STATUS[3];
                $updateData['current_stage'] = 3;
                $updateData['tahap_3_status'] = 'pending';
                $msg = 'Pengajuan "' . $notaLabel . '" disetujui ' . $stageRoles[2] . ' dan diteruskan ke ' . $stageRoles[3] . '.';
            } else {
                $updateData['status'] = 'selesai';
                $updateData['current_stage'] = 4;
                $msg = 'Pengajuan "' . $notaLabel . '" disetujui ' . $stageRoles[3] . ' (Selesai).';
            }
        } else {
            $updateData["tahap_{$stage}_status"] = 'rejected';
            $updateData['status'] = 'ditolak';
            $msg = 'Feedback dikirim dan pengajuan "' . $notaLabel . '" dikembalikan kepada pembuat untuk revisi.';
        }

        $notaDinas->update($updateData);

        return redirect()->route('portal.nota-dinas.verifikasi')
            ->with('success', $msg);
    }

    private function resolveCurrentPegawai(): ?Pegawai
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        return $user->pegawai ?: Pegawai::where('nip', $user->nip)->first();
    }

    private function canModifyNotaDinas(NotaDinas $notaDinas, $user, ?Pegawai $pegawai): bool
    {
        return $user->isAdmin()
            || $notaDinas->user_id === $user->id
            || ($pegawai && $notaDinas->pegawai_id === $pegawai->id);
    }

    private function canViewNotaDinas(NotaDinas $notaDinas, $user, ?Pegawai $pegawai): bool
    {
        return $this->canModifyNotaDinas($notaDinas, $user, $pegawai)
            || ($pegawai && $pegawai->isNotaDinasVerifier());
    }

    private function ensureAdminRouteAuthorized(Request $request): void
    {
        if ($request->routeIs('persuratan.*') && !Auth::user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan. Menu ini khusus Administrator.');
        }
    }

    private function redirectRouteFor(Request $request): string
    {
        return $request->routeIs('persuratan.*') ? 'persuratan.nota-dinas' : 'portal.nota-dinas';
    }

    private function validateNotaDinasPayload(Request $request, bool $fileRequired): array
    {
        $fileRule = $fileRequired ? 'required' : 'nullable';

        $validated = $request->validate([
            'file_nota' => [$fileRule, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . (self::MAX_FILE_MB * 1024)],
            'nomor_nota' => ['nullable', 'string', 'max:100'],
            'tanggal_nota' => ['required', 'date'],
            'hal' => ['required', 'string', 'max:2000'],
            'lokasi_dinas' => ['required', 'string', 'max:500'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'berkendara' => ['required', 'in:Umum,Pribadi'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'kepada' => ['nullable', 'string', 'max:255'],
            'dari' => ['nullable', 'string', 'max:255'],
            'pegawai_ditugaskan' => ['required', 'array', 'min:1'],
            'pegawai_ditugaskan.*.pegawai_id' => ['required', 'integer', 'distinct', 'exists:pegawais,id'],
        ], [
            'file_nota.required' => 'Berkas dasar Surat Tugas wajib diunggah.',
            'file_nota.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
            'file_nota.max' => 'Ukuran berkas maksimal ' . self::MAX_FILE_MB . ' MB.',
            'nomor_nota.required' => 'Nomor Surat wajib diisi.',
            'tanggal_nota.required' => 'Tanggal surat wajib diisi.',
            'hal.required' => 'Perihal wajib diisi.',
            'lokasi_dinas.required' => 'Lokasi Dinas wajib diisi.',
            'keperluan.required' => 'Keperluan wajib diisi.',
            'berkendara.required' => 'Pilihan Berkendara wajib dipilih.',
            'berkendara.in' => 'Pilihan Berkendara harus Umum atau Pribadi.',
            'tanggal_mulai.required' => 'Tanggal Mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal Selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.',
            'pegawai_ditugaskan.required' => 'Minimal 1 pegawai yang ditugaskan wajib dipilih.',
            'pegawai_ditugaskan.min' => 'Minimal 1 pegawai yang ditugaskan wajib dipilih.',
            'pegawai_ditugaskan.*.pegawai_id.required' => 'Pegawai yang ditugaskan wajib dipilih dari daftar master pegawai.',
            'pegawai_ditugaskan.*.pegawai_id.exists' => 'Pegawai yang dipilih tidak terdaftar pada data master pegawai.',
        ]);

        $pegawaiIds = collect($validated['pegawai_ditugaskan'])
            ->pluck('pegawai_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $pegawaiMap = Pegawai::whereIn('id', $pegawaiIds)->get()->keyBy('id');

        return [$validated, $pegawaiIds, $pegawaiMap];
    }

    private function syncPegawaiDitugaskan(NotaDinas $notaDinas, Collection $pegawaiIds, Collection $pegawaiMap): void
    {
        foreach ($pegawaiIds as $index => $pegawaiId) {
            $masterPegawai = $pegawaiMap->get($pegawaiId);
            if (!$masterPegawai) {
                continue;
            }

            NotaDinasPegawai::create([
                'nota_dinas_id' => $notaDinas->id,
                'pegawai_id' => $masterPegawai->id,
                'nama' => $masterPegawai->nama,
                'nip' => trim((string) $masterPegawai->nip) ?: '-',
                'sumber' => 'master',
                'urutan' => $index + 1,
            ]);
        }
    }

    /**
     * Preview PDF Kop Surat & Kerangka Surat Tugas ukuran F4 (215 x 330 mm).
     */
    public function previewKopPdf()
    {
        return $this->renderSuratTugasPdf([
            'documentTitle' => 'Kop Surat Tugas (F4) - PPSDMAP',
            'tahunSurat' => now()->format('Y'),
            'bulanTahunSurat' => $this->formatBulanTahunIndo(now()),
        ], 'kop-surat-tugas-f4.pdf');
    }

    /**
     * Generate Preview PDF F4 langsung dari isian form popup Ajukan/Revisi Surat Tugas (tanpa menyimpan ke DB).
     */
    public function previewDraftPdf(Request $request)
    {
        $validated = $request->validate([
            'nomor_nota' => ['nullable', 'string', 'max:100'],
            'tanggal_nota' => ['nullable', 'date'],
            'hal' => ['nullable', 'string', 'max:2000'],
            'lokasi_dinas' => ['nullable', 'string', 'max:500'],
            'keperluan' => ['nullable', 'string', 'max:1000'],
            'berkendara' => ['nullable', 'in:Umum,Pribadi'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'pegawai_ditugaskan' => ['nullable', 'array'],
            'pegawai_ditugaskan.*.pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
        ]);

        $tglNota = !empty($validated['tanggal_nota']) ? Carbon::parse($validated['tanggal_nota']) : null;
        $tglMulai = !empty($validated['tanggal_mulai']) ? Carbon::parse($validated['tanggal_mulai']) : null;
        $tglSelesai = !empty($validated['tanggal_selesai']) ? Carbon::parse($validated['tanggal_selesai']) : $tglMulai;

        $pegawaiIds = collect($validated['pegawai_ditugaskan'] ?? [])
            ->pluck('pegawai_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $pegawaiMap = $pegawaiIds->isNotEmpty()
            ? Pegawai::whereIn('id', $pegawaiIds)->get(['id', 'nama', 'nip', 'gol', 'status', 'jabatan'])->keyBy('id')
            : collect();

        $pegawaiList = $pegawaiIds->map(function (int $id) use ($pegawaiMap) {
            $p = $pegawaiMap->get($id);
            if (!$p) {
                return null;
            }
            return [
                'nama' => $p->nama,
                'nip' => trim((string) $p->nip) ?: '-',
                'pangkat_gol' => Pegawai::formatPangkatGol($p->gol, $p->status),
                'jabatan' => trim((string) $p->jabatan) ?: '-',
            ];
        })->filter()->values()->toArray();

        $refDate = $tglNota ?: now();
        $nomorSurat = trim((string) ($validated['nomor_nota'] ?? ''));
        $dasarItems = $this->parseDasarItems((string) ($validated['hal'] ?? ''));

        return $this->renderSuratTugasPdf([
            'documentTitle' => 'Preview Surat Tugas (F4) - PPSDMAP',
            'nomorSurat' => $nomorSurat,
            'tahunSurat' => $refDate->format('Y'),
            'bulanTahunSurat' => $this->formatBulanTahunIndo($refDate),
            'tanggalSuratLengkap' => $tglNota ? $this->formatTanggalSuratLengkap($tglNota) : '',
            'dasarItems' => $dasarItems,
            'lokasiDinas' => trim((string) ($validated['lokasi_dinas'] ?? '')),
            'keperluan' => trim((string) ($validated['keperluan'] ?? '')),
            'berkendara' => $validated['berkendara'] ?? 'Umum',
            'rentangTanggal' => ($tglMulai || $tglSelesai) ? NotaDinas::formatRentangTanggal($tglMulai, $tglSelesai, false) : '',
            'tanggalMulaiShort' => $tglMulai ? NotaDinas::formatTanggalIndo($tglMulai, true) : '',
            'tanggalSelesaiShort' => $tglSelesai ? NotaDinas::formatTanggalIndo($tglSelesai, true) : '',
            'pegawaiList' => $pegawaiList,
        ], 'preview-surat-tugas-f4.pdf');
    }

    /**
     * Generate & stream PDF Surat Tugas F4 untuk data pengajuan tersimpan (otomatis 1 halaman atau + Lampiran).
     */
    public function showPdf($id)
    {
        $user = Auth::user();
        $pegawai = $this->resolveCurrentPegawai();
        $notaDinas = NotaDinas::with(['pegawaiDitugaskan.pegawai'])->findOrFail($id);

        if (!$this->canViewNotaDinas($notaDinas, $user, $pegawai)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat PDF Surat Tugas ini.');
        }

        $pegawaiList = $notaDinas->pegawaiDitugaskan->map(function (NotaDinasPegawai $item) {
            return [
                'nama' => $item->nama,
                'nip' => trim((string) $item->nip) ?: '-',
                'pangkat_gol' => Pegawai::formatPangkatGol($item->pegawai?->gol, $item->pegawai?->status),
                'jabatan' => trim((string) ($item->pegawai?->jabatan ?? '')) ?: '-',
            ];
        })->values()->toArray();

        $refDate = $notaDinas->tanggal_nota ?: $notaDinas->created_at ?: now();
        $tglMulai = $notaDinas->tanggal_mulai;
        $tglSelesai = $notaDinas->tanggal_selesai ?: $tglMulai;

        $nomorSurat = trim((string) ($notaDinas->nomor_nota ?? ''));
        $dasarItems = $this->parseDasarItems((string) $notaDinas->hal);

        $slugNomor = trim((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $nomorSurat), '-');
        $safeFile = 'surat-tugas-' . ($slugNomor !== '' ? $slugNomor : $notaDinas->id) . '.pdf';

        return $this->renderSuratTugasPdf([
            'documentTitle' => 'Surat Tugas' . ($nomorSurat !== '' ? ' - ST-PPSDMAP ' . $nomorSurat : ''),
            'nomorSurat' => $nomorSurat,
            'tahunSurat' => $refDate->format('Y'),
            'bulanTahunSurat' => $this->formatBulanTahunIndo($refDate),
            'tanggalSuratLengkap' => $notaDinas->tanggal_nota ? $this->formatTanggalSuratLengkap($notaDinas->tanggal_nota) : '',
            'dasarItems' => $dasarItems,
            'lokasiDinas' => trim((string) ($notaDinas->lokasi_dinas ?? '')),
            'keperluan' => trim((string) ($notaDinas->keperluan ?? '')),
            'berkendara' => $notaDinas->berkendara ?: 'Umum',
            'rentangTanggal' => ($tglMulai || $tglSelesai) ? NotaDinas::formatRentangTanggal($tglMulai, $tglSelesai, false) : '',
            'tanggalMulaiShort' => $tglMulai ? NotaDinas::formatTanggalIndo($tglMulai, true) : '',
            'tanggalSelesaiShort' => $tglSelesai ? NotaDinas::formatTanggalIndo($tglSelesai, true) : '',
            'pegawaiList' => $pegawaiList,
        ], $safeFile);
    }

    /**
     * Upload atau perbarui Template Kop Surat PDF (Khusus Admin).
     */
    public function uploadKopTemplate(Request $request)
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan. Menu ini khusus Administrator.');
        }

        $existing = $this->getKopTemplateInfo();
        $mustUploadFile = !$existing['has_custom'] || $request->hasFile('kop_pdf');

        $rules = [
            'kop_pdf' => [$mustUploadFile ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:' . (self::MAX_FILE_MB * 1024)],
            'kop_bg_image' => [$mustUploadFile ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png', 'max:' . (self::MAX_FILE_MB * 1024)],
            'content_top_mm' => ['nullable', 'integer', 'min:15', 'max:120'],
            'content_bottom_mm' => ['nullable', 'integer', 'min:10', 'max:80'],
        ];

        $validated = $request->validate($rules, [
            'kop_pdf.required' => 'Pilih file PDF Kop Surat ukuran F4 terlebih dahulu.',
            'kop_pdf.mimes' => 'Format template kop surat harus berupa file PDF.',
            'kop_pdf.max' => 'Ukuran file PDF kop surat maksimal ' . self::MAX_FILE_MB . ' MB.',
            'kop_bg_image.required' => 'Pratinjau halaman 1 PDF belum selesai diproses. Silakan pilih ulang file PDF lalu tunggu hingga pratinjau muncul.',
            'kop_bg_image.mimes' => 'Gambar latar kop surat tidak valid.',
            'content_top_mm.min' => 'Jarak atas isi surat minimal 15 mm.',
            'content_top_mm.max' => 'Jarak atas isi surat maksimal 120 mm.',
        ]);

        $disk = Storage::disk('public');
        $contentTopMm = isset($validated['content_top_mm']) ? (int) $validated['content_top_mm'] : (int) $existing['content_top_mm'];
        $contentBottomMm = isset($validated['content_bottom_mm']) ? (int) $validated['content_bottom_mm'] : (int) $existing['content_bottom_mm'];

        $originalName = $existing['original_name'];
        $fileSize = $existing['file_size'];
        $bgPath = $existing['bg_image_path'] ?: self::KOP_BG_PATH;

        if ($request->hasFile('kop_pdf')) {
            $pdfFile = $request->file('kop_pdf');
            $bgFile = $request->file('kop_bg_image');
            $bgExt = strtolower($bgFile->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($bgExt, ['jpg', 'jpeg', 'png'], true)) {
                $bgExt = 'jpg';
            }
            $bgPath = 'kop-surat/template-kop-bg.' . $bgExt;

            // Hapus latar lama bila ekstensi berbeda
            if (!empty($existing['bg_image_path']) && $existing['bg_image_path'] !== $bgPath) {
                $disk->delete($existing['bg_image_path']);
            }

            $disk->putFileAs('kop-surat', $pdfFile, basename(self::KOP_PDF_PATH));
            $disk->putFileAs('kop-surat', $bgFile, basename($bgPath));

            $originalName = $pdfFile->getClientOriginalName();
            $fileSize = $this->formatFileSize((int) $pdfFile->getSize());
        }

        $config = [
            'pdf_path' => self::KOP_PDF_PATH,
            'bg_image_path' => $bgPath,
            'original_name' => $originalName,
            'file_size' => $fileSize,
            'content_top_mm' => $contentTopMm,
            'content_bottom_mm' => $contentBottomMm,
            'updated_at' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            'updated_by' => Auth::user()?->name ?: 'Administrator',
            'version' => time(),
        ];

        $disk->put(self::KOP_CONFIG_PATH, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return redirect()->route('persuratan.nota-dinas')
            ->with('success', 'Template Kop Surat PDF "' . $originalName . '" berhasil disimpan.');
    }

    /**
     * Reset Template Kop Surat kembali ke Kop Default bawaan sistem (Khusus Admin).
     */
    public function resetKopTemplate()
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan. Menu ini khusus Administrator.');
        }

        $disk = Storage::disk('public');
        $existing = $this->getKopTemplateInfo();

        foreach (array_filter([self::KOP_CONFIG_PATH, self::KOP_PDF_PATH, self::KOP_BG_PATH, $existing['bg_image_path'] ?? null]) as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }

        return redirect()->route('persuratan.nota-dinas')
            ->with('success', 'Template Kop Surat dikembalikan ke Kop Default bawaan sistem.');
    }

    private function getKopTemplateInfo(): array
    {
        $default = [
            'has_custom' => false,
            'pdf_path' => null,
            'bg_image_path' => null,
            'original_name' => '',
            'file_size' => '',
            'content_top_mm' => self::DEFAULT_CONTENT_TOP_MM,
            'content_bottom_mm' => self::DEFAULT_CONTENT_BOTTOM_MM,
            'updated_at' => '',
            'updated_by' => '',
            'pdf_url' => null,
            'version' => 0,
        ];

        $disk = Storage::disk('public');
        if (!$disk->exists(self::KOP_CONFIG_PATH)) {
            return $default;
        }

        $decoded = json_decode((string) $disk->get(self::KOP_CONFIG_PATH), true);
        if (!is_array($decoded)) {
            return $default;
        }

        $bgPath = (string) ($decoded['bg_image_path'] ?? self::KOP_BG_PATH);
        $pdfPath = (string) ($decoded['pdf_path'] ?? self::KOP_PDF_PATH);
        if (!$disk->exists($bgPath)) {
            return $default;
        }

        return [
            'has_custom' => true,
            'pdf_path' => $pdfPath,
            'bg_image_path' => $bgPath,
            'original_name' => (string) ($decoded['original_name'] ?? 'template-kop.pdf'),
            'file_size' => (string) ($decoded['file_size'] ?? ''),
            'content_top_mm' => max(15, min(120, (int) ($decoded['content_top_mm'] ?? self::DEFAULT_CONTENT_TOP_MM))),
            'content_bottom_mm' => max(10, min(80, (int) ($decoded['content_bottom_mm'] ?? self::DEFAULT_CONTENT_BOTTOM_MM))),
            'updated_at' => (string) ($decoded['updated_at'] ?? ''),
            'updated_by' => (string) ($decoded['updated_by'] ?? ''),
            'pdf_url' => $disk->exists($pdfPath) ? asset('storage/' . $pdfPath) : null,
            'version' => (int) ($decoded['version'] ?? 1),
        ];
    }

    private function buildStorageImageDataUri(?string $storagePath): ?string
    {
        if (empty($storagePath)) {
            return null;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($storagePath)) {
            return null;
        }

        $ext = strtolower(pathinfo($storagePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return 'data:' . $mime . ';base64,' . base64_encode((string) $disk->get($storagePath));
    }

    private function renderSuratTugasPdf(array $viewData, string $filename)
    {
        $signer = $this->resolveStage3Signer();
        $kopInfo = $this->getKopTemplateInfo();
        $kopTemplateBgSrc = $kopInfo['has_custom']
            ? $this->buildStorageImageDataUri($kopInfo['bg_image_path'])
            : null;

        $payload = array_merge([
            'documentTitle' => 'Surat Tugas - PPSDMAP',
            'nomorSurat' => '',
            'kopTemplateBgSrc' => $kopTemplateBgSrc,
            'contentTopMm' => $kopInfo['content_top_mm'],
            'contentBottomMm' => $kopInfo['content_bottom_mm'],
            'logoKemenhubSrc' => $this->buildPdfImageDataUri('images/kop-kemenhub.jpg'),
            'logoCompetencySrc' => $this->buildPdfImageDataUri('images/kop-competency.jpg'),
            'logoIsoSrc' => null,
            'logoLkppSrc' => null,
            'logoLanSrc' => null,
            'tahunSurat' => now()->format('Y'),
            'bulanTahunSurat' => $this->formatBulanTahunIndo(now()),
            'tanggalSuratLengkap' => '',
            'penandatanganNama' => $signer['nama'],
            'penandatanganNip' => $signer['nip'],
            'dasarItems' => [],
            'lokasiDinas' => '',
            'keperluan' => '',
            'berkendara' => 'Umum',
            'rentangTanggal' => '',
            'tanggalMulaiShort' => '',
            'tanggalSelesaiShort' => '',
            'pegawaiList' => [],
        ], $viewData);

        $pdf = Pdf::setOption(['isFontSubsettingEnabled' => true])
            ->loadView('surat-tugas.pdf', $payload)
            ->setPaper(self::F4_PAPER, 'portrait');

        $output = $pdf->output();

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $filename) . '"',
            'Content-Length' => (string) strlen($output),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Pecah teks panjang Perihal / Dasar Surat menjadi daftar poin bernomor 1, 2, dst.
     */
    private function parseDasarItems(string $perihal): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($perihal)) ?: [];
        $items = [];

        foreach ($lines as $line) {
            $clean = trim($line);
            if ($clean === '') {
                continue;
            }
            // Hindari penomoran ganda jika pengguna mengetik "1. " atau "2. " di awal baris
            $clean = preg_replace('/^\d+\.\s*/', '', $clean);
            if ($clean !== '') {
                $items[] = $clean;
            }
        }

        return $items;
    }

    private function formatTanggalSuratLengkap(\Carbon\CarbonInterface $date): string
    {
        return $date->format('j') . ' ' . $this->formatBulanTahunIndo($date);
    }

    private function formatBulanTahunIndo(\Carbon\CarbonInterface $date): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return ($bulan[(int) $date->format('n')] ?? $date->format('F')) . ' ' . $date->format('Y');
    }

    private function resolveStage3Signer(): array
    {
        $roleName = strtolower(trim(NotaDinas::stageRoleName(3)));
        $signer = Pegawai::whereNotNull('jabatan_unit_kerja')
            ->get(['nama', 'nip', 'jabatan_unit_kerja'])
            ->first(fn (Pegawai $p) => strtolower(trim((string) $p->jabatan_unit_kerja)) === $roleName);

        return [
            'nama' => $signer ? ucwords(strtolower($signer->nama)) : 'Ali Fikri',
            'nip' => $signer && trim((string) $signer->nip) !== '' ? trim((string) $signer->nip) : '19780618 200212 1 006',
        ];
    }

    private function buildPdfImageDataUri(string $relativePublicPath): ?string
    {
        $fullPath = public_path($relativePublicPath);
        if (!is_file($fullPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format(max(1, round($bytes / 1024))) . ' KB';
        }
        return $bytes . ' B';
    }
}
