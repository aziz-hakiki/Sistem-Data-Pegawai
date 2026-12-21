<?php

namespace App\Http\Controllers;

use App\Models\NotaDinas;
use App\Models\NotaDinasPegawai;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NotaDinasController extends Controller
{
    private const MAX_FILE_MB = 10;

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

        $query = NotaDinas::with(['pegawaiDitugaskan', 'pegawai', 'user'])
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

        try {
            DB::transaction(function () use ($validated, $pegawaiIds, $pegawaiMap, $user, $pegawai, $storedPath, $originalName, $fileSize) {
                $notaDinas = NotaDinas::create([
                    'user_id' => $user->id,
                    'pegawai_id' => $pegawai?->id,
                    'nomor_nota' => trim($validated['nomor_nota']),
                    'hal' => trim($validated['hal']),
                    'kepada' => trim($validated['kepada']),
                    'dari' => trim($validated['dari']),
                    'tanggal_nota' => $validated['tanggal_nota'],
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

        return redirect()->route($this->redirectRouteFor($request))
            ->with('success', 'Pengajuan Nota Dinas "' . trim($validated['nomor_nota']) . '" berhasil disimpan dan dikirim ke antrean ' . NotaDinas::stageRoleName(1) . '.');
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

        try {
            DB::transaction(function () use ($notaDinas, $validated, $pegawaiIds, $pegawaiMap, $newStoredPath, $newOriginalName, $newFileSize) {
                $notaDinas->update([
                    'nomor_nota' => trim($validated['nomor_nota']),
                    'hal' => trim($validated['hal']),
                    'kepada' => trim($validated['kepada']),
                    'dari' => trim($validated['dari']),
                    'tanggal_nota' => $validated['tanggal_nota'],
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

        return redirect()->route($this->redirectRouteFor($request))
            ->with('success', 'Revisi Nota Dinas "' . trim($validated['nomor_nota']) . '" berhasil dikirim ulang ke Tahap 1 (' . NotaDinas::stageRoleName(1) . ').');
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

        $nomor = $notaDinas->nomor_nota;
        $notaDinas->deleteStoredFile();
        $notaDinas->delete();

        return redirect()->route($this->redirectRouteFor($request))
            ->with('success', 'Pengajuan Nota Dinas "' . $nomor . '" berhasil dihapus.');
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

        $pendingItems = NotaDinas::with(['pegawaiDitugaskan', 'pegawai', 'user'])
            ->where('status', $pendingStatus)
            ->latest('id')
            ->get()
            ->map(fn (NotaDinas $nd) => $nd->toFrontendPayload($stageRoles))
            ->values()
            ->toArray();

        $historyItems = NotaDinas::with(['pegawaiDitugaskan', 'pegawai', 'user'])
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

        if ($notaDinas->status !== $expectedStatus) {
            return redirect()->route('portal.nota-dinas.verifikasi')
                ->with('error', 'Nota Dinas "' . $notaDinas->nomor_nota . '" tidak sedang menunggu verifikasi pada tahap Anda.');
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
                $msg = 'Nota Dinas "' . $notaDinas->nomor_nota . '" disetujui ' . $stageRoles[1] . ' dan diteruskan ke ' . $stageRoles[2] . '.';
            } elseif ($stage === 2) {
                $updateData['status'] = NotaDinas::STAGE_PENDING_STATUS[3];
                $updateData['current_stage'] = 3;
                $updateData['tahap_3_status'] = 'pending';
                $msg = 'Nota Dinas "' . $notaDinas->nomor_nota . '" disetujui ' . $stageRoles[2] . ' dan diteruskan ke ' . $stageRoles[3] . '.';
            } else {
                $updateData['status'] = 'selesai';
                $updateData['current_stage'] = 4;
                $msg = 'Nota Dinas "' . $notaDinas->nomor_nota . '" disetujui ' . $stageRoles[3] . ' (Selesai).';
            }
        } else {
            $updateData["tahap_{$stage}_status"] = 'rejected';
            $updateData['status'] = 'ditolak';
            $msg = 'Feedback dikirim dan Nota Dinas "' . $notaDinas->nomor_nota . '" dikembalikan kepada pembuat untuk revisi.';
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
            'nomor_nota' => ['required', 'string', 'max:100'],
            'tanggal_nota' => ['required', 'date'],
            'hal' => ['required', 'string', 'max:255'],
            'kepada' => ['required', 'string', 'max:255'],
            'dari' => ['required', 'string', 'max:255'],
            'pegawai_ditugaskan' => ['required', 'array', 'min:1'],
            'pegawai_ditugaskan.*.pegawai_id' => ['required', 'integer', 'distinct', 'exists:pegawais,id'],
        ], [
            'file_nota.required' => 'File surat Nota Dinas wajib diunggah.',
            'file_nota.mimes' => 'Format file Nota Dinas harus PDF, JPG, JPEG, atau PNG.',
            'file_nota.max' => 'Ukuran file Nota Dinas maksimal ' . self::MAX_FILE_MB . ' MB.',
            'nomor_nota.required' => 'Nomor Nota wajib diisi.',
            'tanggal_nota.required' => 'Tanggal Nota wajib diisi.',
            'hal.required' => 'Hal surat wajib diisi.',
            'kepada.required' => 'Tujuan (Kepada) wajib diisi.',
            'dari.required' => 'Asal surat (Dari) wajib diisi.',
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
