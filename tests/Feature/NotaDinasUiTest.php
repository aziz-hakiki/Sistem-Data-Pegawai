<?php

namespace Tests\Feature;

use App\Models\NotaDinas;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotaDinasUiTest extends TestCase
{
    use RefreshDatabase;

    private function createPegawaiUser(
        string $nama = 'Letdi Setyoningsih',
        string $nip = '198402162006042001',
        ?string $jabatanUnitKerja = null,
        string $unitKerja = 'Bagian Umum'
    ): array {
        $pegawai = Pegawai::create([
            'nama' => $nama,
            'nip' => $nip,
            'jabatan' => 'Analis SDM',
            'unit_kerja' => $unitKerja,
            'jabatan_unit_kerja' => $jabatanUnitKerja,
            'status' => 'PNS',
        ]);

        $user = User::factory()->create([
            'name' => $pegawai->nama,
            'nip' => $pegawai->nip,
            'pegawai_id' => $pegawai->id,
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);

        return [$pegawai, $user];
    }

    public function test_unauthenticated_users_are_redirected_from_nota_dinas_routes(): void
    {
        $this->get('/portal/nota-dinas')->assertRedirect(route('login'));
        $this->post('/portal/nota-dinas', [])->assertRedirect(route('login'));
        $this->put('/portal/nota-dinas/1', [])->assertRedirect(route('login'));
        $this->delete('/portal/nota-dinas/1')->assertRedirect(route('login'));
        $this->get('/portal/verifikasi-nota-dinas')->assertRedirect(route('login'));
        $this->post('/portal/verifikasi-nota-dinas/1', [])->assertRedirect(route('login'));
        $this->get('/persuratan/nota-dinas')->assertRedirect(route('login'));
        $this->post('/persuratan/nota-dinas', [])->assertRedirect(route('login'));
        $this->put('/persuratan/nota-dinas/1', [])->assertRedirect(route('login'));
        $this->delete('/persuratan/nota-dinas/1')->assertRedirect(route('login'));
        $this->get('/surat-tugas/preview-kop-pdf')->assertRedirect(route('login'));
        $this->post('/surat-tugas/preview-pdf', [])->assertRedirect(route('login'));
        $this->get('/surat-tugas/1/pdf')->assertRedirect(route('login'));
        $this->post('/persuratan/kop-surat', [])->assertRedirect(route('login'));
        $this->delete('/persuratan/kop-surat')->assertRedirect(route('login'));
    }

    public function test_pegawai_sees_persuratan_menu_with_nota_dinas_submenu_and_file_column_ui(): void
    {
        [, $user] = $this->createPegawaiUser();

        // Menu Persuratan -> Surat Tugas tampil di Portal Pegawai, namun Verifikasi tidak tampil untuk pegawai biasa
        $portalHome = $this->actingAs($user)->get(route('portal.dashboard'));
        $portalHome->assertOk();
        $portalHome->assertSee('Persuratan');
        $portalHome->assertSee('Surat Tugas');
        $portalHome->assertSee(route('portal.nota-dinas'), false);
        $portalHome->assertDontSee(route('portal.nota-dinas.verifikasi'), false);

        // Pegawai biasa tidak dapat mengakses menu Verifikasi
        $this->actingAs($user)->get(route('portal.nota-dinas.verifikasi'))->assertForbidden();

        // Halaman submenu Surat Tugas dapat dibuka dengan kolom Feedback Kepala Tim & tombol file gabungan
        $notaRes = $this->actingAs($user)->get(route('portal.nota-dinas'));
        $notaRes->assertOk();
        $notaRes->assertSee('Persuratan');
        $notaRes->assertSee('Surat Tugas');
        $notaRes->assertSee('Ajukan Surat Tugas');
        $notaRes->assertDontSee('Preview Kop Surat (F4)');
        $notaRes->assertDontSee('Upload / Ganti Kop PDF');
        $notaRes->assertSee('Dasar Surat Tugas');
        $notaRes->assertSee('Nomor Surat');
        $notaRes->assertSee('Perihal');
        $notaRes->assertSee('<textarea name="hal"', false);
        $notaRes->assertSee('Pilih Berkas');
        $notaRes->assertSee('Lokasi Dinas');
        $notaRes->assertSee('<textarea name="lokasi_dinas"', false);
        $notaRes->assertSee('Keperluan');
        $notaRes->assertSee('Berkendara');
        $notaRes->assertSee('Tanggal Mulai');
        $notaRes->assertSee('Tanggal Selesai');
        $notaRes->assertSee('Preview PDF (F4)');
        $notaRes->assertDontSee('>Catatan</th>', false);
        $notaRes->assertSee('openPreviewModal(item.file_url', false);
        $notaRes->assertSee('name="file_nota"', false);
        $notaRes->assertSee('Cari nama atau NIP pegawai...');
        $notaRes->assertDontSee('Tambah dari Master');
        $notaRes->assertDontSee('Input Manual');
        $notaRes->assertSee('sm:max-w-xl', false);
        $notaRes->assertSee('sm:w-52', false);
        $notaRes->assertSee('Hapus pencarian', false);
        $notaRes->assertSee('Reset Filter');
        $notaRes->assertDontSee('font-mono', false);
    }

    public function test_pegawai_can_submit_nota_dinas_with_uploaded_file_and_master_staff_list(): void
    {
        Storage::fake('public');

        [$pengaju, $user] = $this->createPegawaiUser();
        $rekan = Pegawai::create([
            'nama' => 'Katenu',
            'nip' => '198205022005021001',
            'jabatan' => 'Pranata Komputer',
            'unit_kerja' => 'Bagian Umum',
            'status' => 'PNS',
        ]);

        $file = UploadedFile::fake()->create('nota-dinas-50.pdf', 320, 'application/pdf');

        $response = $this->actingAs($user)->post(route('portal.nota-dinas.store'), [
            'file_nota' => $file,
            'nomor_nota' => '50/Bag.1/X/2023',
            'tanggal_nota' => '2023-10-03',
            'hal' => 'Permohonan Penerbitan Surat Tugas',
            'lokasi_dinas' => 'Gedung Karsa Lt. 1 Jakarta',
            'keperluan' => 'Monitoring dan Evaluasi Diklat',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2023-10-05',
            'tanggal_selesai' => '2023-10-07',
            'pegawai_ditugaskan' => [
                ['pegawai_id' => $pengaju->id],
                ['pegawai_id' => $rekan->id],
            ],
        ]);

        $response->assertRedirect(route('portal.nota-dinas'));
        $response->assertSessionHas('success');

        $nota = NotaDinas::with('pegawaiDitugaskan')->first();
        $this->assertNotNull($nota);
        $this->assertSame('50/Bag.1/X/2023', $nota->nomor_nota);
        $this->assertSame('Gedung Karsa Lt. 1 Jakarta', $nota->lokasi_dinas);
        $this->assertSame('Monitoring dan Evaluasi Diklat', $nota->keperluan);
        $this->assertSame('Umum', $nota->berkendara);
        $this->assertSame('2023-10-05', $nota->tanggal_mulai?->format('Y-m-d'));
        $this->assertSame('2023-10-07', $nota->tanggal_selesai?->format('Y-m-d'));
        $this->assertSame('nota-dinas-50.pdf', $nota->file_original_name);
        $this->assertSame('menunggu_kepala_tim', $nota->status);
        $this->assertSame(1, $nota->current_stage);
        $this->assertSame('pending', $nota->tahap_1_status);
        $this->assertTrue(Storage::disk('public')->exists($nota->file_path));

        $this->assertCount(2, $nota->pegawaiDitugaskan);
        $this->assertSame('Letdi Setyoningsih', $nota->pegawaiDitugaskan[0]->nama);
        $this->assertSame('198402162006042001', $nota->pegawaiDitugaskan[0]->nip);
        $this->assertSame('Katenu', $nota->pegawaiDitugaskan[1]->nama);
        $this->assertSame('198205022005021001', $nota->pegawaiDitugaskan[1]->nip);

        // File dan data tampil di halaman tabel Nota Dinas
        $indexRes = $this->actingAs($user)->get(route('portal.nota-dinas'));
        $indexRes->assertOk();
        $indexRes->assertSee('50/Bag.1/X/2023');
        $indexRes->assertSee('nota-dinas-50.pdf');
        $indexRes->assertSee('Katenu');
    }

    public function test_pegawai_submission_validates_required_file_and_staff_and_supports_delete(): void
    {
        Storage::fake('public');

        [$pengaju, $user] = $this->createPegawaiUser();
        [, $otherUser] = $this->createPegawaiUser('Pegawai Lain', '199101012020011002');

        // Invalid submission without file & staff (nomor_nota bersifat opsional)
        $invalidRes = $this->actingAs($user)->post(route('portal.nota-dinas.store'), [
            'nomor_nota' => '',
        ]);
        $invalidRes->assertSessionHasErrors([
            'file_nota', 'tanggal_nota', 'hal',
            'lokasi_dinas', 'keperluan', 'berkendara', 'tanggal_mulai', 'tanggal_selesai', 'pegawai_ditugaskan',
        ]);
        $invalidRes->assertSessionDoesntHaveErrors('nomor_nota');

        // Store valid record
        $file = UploadedFile::fake()->create('nota-scan.pdf', 120, 'application/pdf');
        $this->actingAs($user)->post(route('portal.nota-dinas.store'), [
            'file_nota' => $file,
            'nomor_nota' => '51/Bag.1/X/2026',
            'tanggal_nota' => '2026-12-15',
            'hal' => 'Permohonan Tugas',
            'lokasi_dinas' => 'Kantor Kemenhub Jakarta',
            'keperluan' => 'Koordinasi Kepegawaian',
            'berkendara' => 'Pribadi',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-19',
            'pegawai_ditugaskan' => [
                ['pegawai_id' => $pengaju->id, 'nama' => $pengaju->nama, 'nip' => $pengaju->nip, 'sumber' => 'master'],
            ],
        ])->assertRedirect(route('portal.nota-dinas'));

        $nota = NotaDinas::firstOrFail();
        $storedPath = $nota->file_path;
        $this->assertTrue(Storage::disk('public')->exists($storedPath));

        // Other pegawai cannot see or delete this record
        $this->flushSession();
        $otherRes = $this->actingAs($otherUser)->get(route('portal.nota-dinas'));
        $otherRes->assertOk();
        $otherRes->assertDontSee('51/Bag.1/X/2026');
        $this->assertSame([], $otherRes->viewData('submissions'));
        $this->actingAs($otherUser)->delete(route('portal.nota-dinas.destroy', $nota->id))->assertForbidden();

        // Owner can delete while status is menunggu_kepala_tim
        $this->actingAs($user)->delete(route('portal.nota-dinas.destroy', $nota->id))
            ->assertRedirect(route('portal.nota-dinas'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('nota_dinas', ['id' => $nota->id]);
        $this->assertFalse(Storage::disk('public')->exists($storedPath));
    }

    public function test_three_stage_verification_with_kepala_tim_feedback_and_pegawai_revision_workflow(): void
    {
        Storage::fake('public');

        // Pengaju berasal dari unit kerja berbeda (semua verifikator melihat seluruh pengajuan)
        [$pengaju, $pengajuUser] = $this->createPegawaiUser(
            'Dian Pengaju',
            '199001012018012001',
            null,
            'Bidang Diklat Manajerial'
        );
        [$kepalaTim, $kepalaTimUser] = $this->createPegawaiUser(
            'Budi Kepala Tim',
            '198201012006041001',
            'Kepala Tim',
            'Bagian Umum'
        );
        [$kepalaBagian, $kepalaBagianUser] = $this->createPegawaiUser(
            'Yok Kepala Bagian',
            '198006102006041001',
            'Kepala Bagian',
            'Bagian Umum'
        );
        [$kepalaPusat, $kepalaPusatUser] = $this->createPegawaiUser(
            'Murdiyanto Kepala Pusat',
            '196703141992031003',
            'Kepala Pusat',
            'Pusat PPSDMAP'
        );

        // Verifikator melihat submenu Verifikasi di sidebar
        $this->actingAs($kepalaTimUser)->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee(route('portal.nota-dinas.verifikasi'), false);

        // 1. Pegawai mengajukan Nota Dinas
        $fileV1 = UploadedFile::fake()->create('nota-v1.pdf', 200, 'application/pdf');
        $this->actingAs($pengajuUser)->post(route('portal.nota-dinas.store'), [
            'file_nota' => $fileV1,
            'nomor_nota' => '99/SALAH/2026',
            'tanggal_nota' => '2026-12-15',
            'hal' => 'Permohonan Surat Tugas Typo',
            'lokasi_dinas' => 'Surabaya',
            'keperluan' => 'Monev Typo',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-22',
            'pegawai_ditugaskan' => [
                ['pegawai_id' => $pengaju->id],
            ],
        ])->assertRedirect(route('portal.nota-dinas'));

        $nota = NotaDinas::firstOrFail();
        $oldFilePath = $nota->file_path;

        // 2. Kepala Tim melihat antrean lintas unit kerja dan menolak dengan Feedback (wajib isi catatan saat reject)
        $timPage = $this->actingAs($kepalaTimUser)->get(route('portal.nota-dinas.verifikasi'));
        $timPage->assertOk();
        $timPage->assertSee('Tahap 1 — Kepala Tim');
        $timPage->assertSee('Menunggu Verifikasi');
        $timPage->assertSee('Riwayat Verifikasi');
        $this->assertCount(1, $timPage->viewData('pendingItems'));
        $this->assertCount(0, $timPage->viewData('historyItems'));

        // Reject tanpa catatan harus gagal validasi
        $this->actingAs($kepalaTimUser)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'reject',
            'catatan' => '',
        ])->assertSessionHasErrors('catatan');

        // Reject dengan Feedback kesalahan penulisan surat
        $this->actingAs($kepalaTimUser)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'reject',
            'catatan' => 'Penulisan nomor nota dan perihal masih salah, mohon diperbaiki.',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        $nota->refresh();
        $this->assertSame('ditolak', $nota->status);
        $this->assertSame('rejected', $nota->tahap_1_status);
        $this->assertSame('Penulisan nomor nota dan perihal masih salah, mohon diperbaiki.', $nota->tahap_1_catatan);
        $this->assertSame($kepalaTim->nama, $nota->tahap_1_verifikator_nama);

        // Feedback Kepala Tim tampil di halaman Nota Dinas pegawai dan di Riwayat Verifikasi Kepala Tim
        $this->flushSession();
        $pegawaiViewAfterReject = $this->actingAs($pengajuUser)->get(route('portal.nota-dinas'));
        $pegawaiViewAfterReject->assertOk();
        $pegawaiViewAfterReject->assertSee('Penulisan nomor nota dan perihal masih salah, mohon diperbaiki.');

        $timHistoryView = $this->actingAs($kepalaTimUser)->get(route('portal.nota-dinas.verifikasi'));
        $this->assertCount(0, $timHistoryView->viewData('pendingItems'));
        $this->assertCount(1, $timHistoryView->viewData('historyItems'));

        // Kepala Bagian belum boleh memverifikasi surat yang masih ditolak
        $this->actingAs($kepalaBagianUser)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
        ])->assertSessionHas('error');

        // 3. Pegawai klik Revisi (ubah data + upload ulang file) -> kembali ke Tahap 1
        $fileV2 = UploadedFile::fake()->create('nota-v2-revisi.pdf', 250, 'application/pdf');
        $this->actingAs($pengajuUser)->put(route('portal.nota-dinas.update', $nota->id), [
            'file_nota' => $fileV2,
            'nomor_nota' => '99/BDM/XII/2026',
            'tanggal_nota' => '2026-12-15',
            'hal' => 'Permohonan Penerbitan Surat Tugas Diklat',
            'lokasi_dinas' => 'Institut Teknologi Sepuluh November Surabaya',
            'keperluan' => 'Monitoring dan Evaluasi Diklat',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-22',
            'pegawai_ditugaskan' => [
                ['pegawai_id' => $pengaju->id],
                ['pegawai_id' => $kepalaTim->id],
            ],
        ])->assertRedirect(route('portal.nota-dinas'));

        $nota->refresh();
        $this->assertSame('menunggu_kepala_tim', $nota->status);
        $this->assertSame(1, $nota->current_stage);
        $this->assertSame('pending', $nota->tahap_1_status);
        $this->assertNull($nota->tahap_1_catatan);
        $this->assertSame('99/BDM/XII/2026', $nota->nomor_nota);
        $this->assertSame('nota-v2-revisi.pdf', $nota->file_original_name);
        $this->assertFalse(Storage::disk('public')->exists($oldFilePath));
        $this->assertTrue(Storage::disk('public')->exists($nota->file_path));

        // 4. Tahap 1 (Kepala Tim) Setujui -> lanjut ke Kepala Bagian
        $this->actingAs($kepalaTimUser)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
            'catatan' => 'Penulisan sudah benar.',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        $nota->refresh();
        $this->assertSame('menunggu_kepala_bagian', $nota->status);
        $this->assertSame(2, $nota->current_stage);
        $this->assertSame('approved', $nota->tahap_1_status);
        $this->assertSame('pending', $nota->tahap_2_status);

        // 5. Tahap 2 (Kepala Bagian) melihat antrean dan Setujui -> lanjut ke Kepala Pusat
        $kabagView = $this->actingAs($kepalaBagianUser)->get(route('portal.nota-dinas.verifikasi'));
        $kabagView->assertOk();
        $this->assertCount(1, $kabagView->viewData('pendingItems'));

        $this->actingAs($kepalaBagianUser)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
            'catatan' => 'Lanjut Kepala Pusat.',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        $nota->refresh();
        $this->assertSame('menunggu_kepala_pusat', $nota->status);
        $this->assertSame(3, $nota->current_stage);
        $this->assertSame('approved', $nota->tahap_2_status);
        $this->assertSame('pending', $nota->tahap_3_status);

        // 6. Tahap 3 (Kepala Pusat) melihat antrean dan Setujui -> Selesai
        $kapusView = $this->actingAs($kepalaPusatUser)->get(route('portal.nota-dinas.verifikasi'));
        $kapusView->assertOk();
        $this->assertCount(1, $kapusView->viewData('pendingItems'));

        $this->actingAs($kepalaPusatUser)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
            'catatan' => 'Disetujui.',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        $nota->refresh();
        $this->assertSame('selesai', $nota->status);
        $this->assertSame(4, $nota->current_stage);
        $this->assertSame('approved', $nota->tahap_3_status);
        $this->assertSame($kepalaPusat->nama, $nota->tahap_3_verifikator_nama);
    }

    public function test_admin_persuratan_nota_dinas_monitoring_and_crud_actions(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'superadmin',
            'status' => 'aktif',
        ]);

        [$pegawaiA, $userA] = $this->createPegawaiUser('Pegawai Pertama', '198801012015011001');
        [$pegawaiB, $userB] = $this->createPegawaiUser('Pegawai Kedua', '198902022016012002');
        [$kepalaTim, $kepalaTimUser] = $this->createPegawaiUser('Indah Kepala Tim', '198610202010122007', 'Kepala Tim');

        // Pegawai biasa tidak boleh mengakses endpoint Admin /persuratan/nota-dinas
        $this->actingAs($userA)->get(route('persuratan.nota-dinas'))->assertForbidden();
        $this->actingAs($userA)->post(route('persuratan.nota-dinas.store'), [])->assertForbidden();
        $this->actingAs($userA)->delete(route('persuratan.nota-dinas.destroy', 1))->assertForbidden();

        // Buat 2 pengajuan dari pegawai berbeda
        $this->actingAs($userA)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('nota-a.pdf', 120, 'application/pdf'),
            'nomor_nota' => '10/ND/2026',
            'tanggal_nota' => '2026-12-16',
            'hal' => 'Perjalanan Dinas A',
            'lokasi_dinas' => 'Jakarta Selatan',
            'keperluan' => 'Rapat Koordinasi A',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-19',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawaiA->id]],
        ])->assertRedirect(route('portal.nota-dinas'));

        $this->actingAs($userB)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('nota-b.pdf', 120, 'application/pdf'),
            'nomor_nota' => '20/ND/2026',
            'tanggal_nota' => '2026-12-16',
            'hal' => 'Perjalanan Dinas B',
            'lokasi_dinas' => 'Bandung',
            'keperluan' => 'Rapat Koordinasi B',
            'berkendara' => 'Pribadi',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-21',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawaiB->id]],
        ])->assertRedirect(route('portal.nota-dinas'));

        $notaA = NotaDinas::where('nomor_nota', '10/ND/2026')->firstOrFail();

        // Kepala Tim menyetujui Nota A -> posisi berpindah ke Tahap 2 (Menunggu Kepala Bagian)
        $this->actingAs($kepalaTimUser)->post(route('portal.nota-dinas.verifikasi.process', $notaA->id), [
            'keputusan' => 'approve',
            'catatan' => 'Sesuai.',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        // Admin melihat menu Persuratan -> Surat Tugas di sidebar dan halaman monitoring seluruh pegawai
        $dashboardRes = $this->actingAs($admin)->get(route('dashboard'));
        $dashboardRes->assertOk();
        $dashboardRes->assertSee('Persuratan');
        $dashboardRes->assertSee('Surat Tugas');
        $dashboardRes->assertSee(route('persuratan.nota-dinas'), false);

        $adminRes = $this->actingAs($admin)->get(route('persuratan.nota-dinas'));
        $adminRes->assertOk();
        $adminRes->assertSee('Perjalanan Dinas A');
        $adminRes->assertSee('Perjalanan Dinas B');
        $adminRes->assertSee('Pegawai Pertama');
        $adminRes->assertSee('Pegawai Kedua');
        $adminRes->assertSee('Indah Kepala Tim');
        $adminRes->assertSee('Ajukan Surat Tugas');
        $adminRes->assertSee('Upload / Ganti Kop PDF');
        $adminRes->assertDontSee('Preview Kop Surat (F4)');
        $adminRes->assertSee('Monitoring Surat Tugas');
        $adminRes->assertSee('stageProgressSummary');

        $submissions = collect($adminRes->viewData('submissions'));
        $this->assertCount(2, $submissions);
        $this->assertSame('menunggu_kepala_bagian', $submissions->firstWhere('nomor_nota', '10/ND/2026')['status_code']);
        $this->assertSame('menunggu_kepala_tim', $submissions->firstWhere('nomor_nota', '20/ND/2026')['status_code']);

        // Admin dapat menambahkan Nota Dinas langsung dari menu Persuratan Admin
        $this->actingAs($admin)->post(route('persuratan.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('nota-admin.pdf', 150, 'application/pdf'),
            'nomor_nota' => '30/ADM/2026',
            'tanggal_nota' => '2026-12-16',
            'hal' => 'Nota Dinas dari Admin',
            'lokasi_dinas' => 'Bogor',
            'keperluan' => 'Tugas Lapangan Admin',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-17',
            'tanggal_selesai' => '2026-12-18',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawaiA->id]],
        ])->assertRedirect(route('persuratan.nota-dinas'));

        $this->assertDatabaseHas('nota_dinas', ['nomor_nota' => '30/ADM/2026']);

        // Admin dapat menghapus pengajuan meski sudah lolos verifikasi Tahap 1
        $this->actingAs($admin)->delete(route('persuratan.nota-dinas.destroy', $notaA->id))
            ->assertRedirect(route('persuratan.nota-dinas'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('nota_dinas', ['id' => $notaA->id]);
    }

    public function test_renamed_jabatan_unit_kerja_keeps_verification_stages_by_master_order(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'superadmin',
            'status' => 'aktif',
        ]);

        // Rename master jabatan_unit_kerja urutan 1 & 2 (sama seperti kasus di aplikasi)
        $stage1Master = \App\Models\MasterData::where('kategori', 'jabatan_unit_kerja')->where('urutan', 1)->firstOrFail();
        $stage2Master = \App\Models\MasterData::where('kategori', 'jabatan_unit_kerja')->where('urutan', 2)->firstOrFail();

        $this->actingAs($admin)->put(route('master-data.update', $stage1Master->id), [
            'kategori' => 'jabatan_unit_kerja',
            'nama' => 'Kepegawaian',
            'urutan' => 1,
        ])->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));

        $this->actingAs($admin)->put(route('master-data.update', $stage2Master->id), [
            'kategori' => 'jabatan_unit_kerja',
            'nama' => 'Kepala Bagian Umum',
            'urutan' => 2,
        ])->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));

        // Tambah urutan 4 (bukan verifikator 3 tahap)
        $this->actingAs($admin)->post(route('master-data.store'), [
            'kategori' => 'jabatan_unit_kerja',
            'nama' => 'Staf Pendukung',
            'urutan' => 4,
        ])->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));

        [$pengaju, $pengajuUser] = $this->createPegawaiUser('Pengaju Surat', '199101012018011001');
        [$verif1, $verif1User] = $this->createPegawaiUser('Indah Kepegawaian', '198610202010122007', 'Kepegawaian');
        [$verif2, $verif2User] = $this->createPegawaiUser('Andhi Kabag Umum', '198510282007121001', 'Kepala Bagian Umum');
        [$verif3, $verif3User] = $this->createPegawaiUser('Ali Kapus', '197806182002121006', 'Kepala Pusat');
        [$nonVerif, $nonVerifUser] = $this->createPegawaiUser('Bukan Verifikator', '199303032020011003', 'Staf Pendukung');
        [$staleOldName, $staleOldUser] = $this->createPegawaiUser('Nama Lama', '199404042020011004', 'Kepala Tim');

        $this->assertSame(1, $verif1->getVerifierStage());
        $this->assertSame(2, $verif2->getVerifierStage());
        $this->assertSame(3, $verif3->getVerifierStage());
        $this->assertNull($nonVerif->getVerifierStage());
        $this->assertNull($staleOldName->getVerifierStage());

        $this->actingAs($nonVerifUser)->get(route('portal.nota-dinas.verifikasi'))->assertForbidden();
        $this->actingAs($staleOldUser)->get(route('portal.nota-dinas.verifikasi'))->assertForbidden();

        // Pengaju mengirim Nota Dinas
        $this->actingAs($pengajuUser)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('nota-kepegawaian.pdf', 150, 'application/pdf'),
            'nomor_nota' => '77/KEP/2026',
            'tanggal_nota' => '2026-12-16',
            'hal' => 'Uji Jabatan Dinamis',
            'lokasi_dinas' => 'Jakarta Pusat',
            'keperluan' => 'Koordinasi Kepegawaian',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-19',
            'pegawai_ditugaskan' => [['pegawai_id' => $pengaju->id]],
        ])->assertRedirect(route('portal.nota-dinas'))
          ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Kepegawaian'));

        $nota = NotaDinas::where('nomor_nota', '77/KEP/2026')->firstOrFail();

        // Admin monitoring melihat label filter & status dinamis
        $adminPage = $this->actingAs($admin)->get(route('persuratan.nota-dinas'));
        $adminPage->assertOk();
        $adminPage->assertSee('Menunggu Kepegawaian');
        $adminPage->assertSee('Menunggu Kepala Bagian Umum');
        $adminPage->assertSee("'kepegawaian': 'Kepeg'", false);
        $adminPage->assertSee("'kepala bagian umum': 'KBU'", false);

        // Verifikator urutan 1 (Kepegawaian) melihat submenu Verifikasi, antrean, dan dapat menyetujui
        $this->actingAs($verif1User)->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee(route('portal.nota-dinas.verifikasi'), false);

        $page1 = $this->actingAs($verif1User)->get(route('portal.nota-dinas.verifikasi'));
        $page1->assertOk();
        $page1->assertSee('Tahap 1 — Kepegawaian');
        $page1->assertSee('Lanjut ke');
        $this->assertCount(1, $page1->viewData('pendingItems'));

        $this->actingAs($verif1User)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
            'catatan' => 'Lolos Kepegawaian.',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'))
          ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Kepegawaian') && str_contains($msg, 'Kepala Bagian Umum'));

        // Verifikator urutan 2 (Kepala Bagian Umum) melihat antrean dan dapat menyetujui ke Kepala Pusat
        $page2 = $this->actingAs($verif2User)->get(route('portal.nota-dinas.verifikasi'));
        $page2->assertOk();
        $page2->assertSee('Tahap 2 — Kepala Bagian Umum');
        $this->assertCount(1, $page2->viewData('pendingItems'));

        $this->actingAs($verif2User)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        // Verifikator urutan 3 (Kepala Pusat) menyetujui hingga Selesai
        $page3 = $this->actingAs($verif3User)->get(route('portal.nota-dinas.verifikasi'));
        $page3->assertOk();
        $page3->assertSee('Tahap 3 — Kepala Pusat');
        $this->assertCount(1, $page3->viewData('pendingItems'));

        $this->actingAs($verif3User)->post(route('portal.nota-dinas.verifikasi.process', $nota->id), [
            'keputusan' => 'approve',
        ])->assertRedirect(route('portal.nota-dinas.verifikasi'));

        $this->assertSame('selesai', $nota->fresh()->status);
    }

    public function test_authenticated_users_can_preview_f4_kop_surat_tugas_pdf(): void
    {
        [, $pegawaiUser] = $this->createPegawaiUser('Pegawai Cek PDF', '199001012018011009');

        $response = $this->actingAs($pegawaiUser)->get(route('surat-tugas.preview-kop-pdf'));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));

        $pdfBytes = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertStringContainsString('609.449 935.433', $pdfBytes);
    }

    public function test_surat_tugas_pdf_generates_one_page_for_single_staff_and_lampiran_page_for_multiple_staff(): void
    {
        Storage::fake('public');

        [$pegawai1, $user1] = $this->createPegawaiUser('Ibnu Romadhona', '198406202006041004');
        $pegawai1->update(['gol' => 'IV/a', 'jabatan' => 'Kepala Bidang Perencanaan']);

        [$pegawai2, $user2] = $this->createPegawaiUser('Akhmad Saeaji Abdillah', '200005012025051002');
        $pegawai2->update(['gol' => 'III/a', 'jabatan' => 'Pengembang Teknologi Pembelajaran Ahli Pertama']);

        [$pegawai3] = $this->createPegawaiUser('Dana Kurniawan', '199611092025051001');
        $pegawai3->update(['gol' => 'III/a', 'jabatan' => 'Pengembang Teknologi Pembelajaran Ahli Pertama']);

        [, $otherUser] = $this->createPegawaiUser('Pegawai Tidak Terkait', '199505052020011005');

        // 1. Validasi tanggal selesai < tanggal mulai ditolak
        $this->actingAs($user1)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('dasar-1.pdf', 120, 'application/pdf'),
            'nomor_nota' => '188/Bid.I/VII/2026',
            'tanggal_nota' => '2026-11-12',
            'hal' => 'Penugasan Ketua Harian',
            'lokasi_dinas' => 'Gedung Karsa Lt. 1 Pusat Informasi Transportasi',
            'keperluan' => 'Penugasan Ketua Harian dan Supervisor',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-11-15',
            'tanggal_selesai' => '2026-11-13',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawai1->id]],
        ])->assertSessionHasErrors('tanggal_selesai');

        // 2. Pengajuan 1 pegawai -> PDF otomatis 1 halaman (ukuran F4)
        $this->actingAs($user1)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('dasar-1.pdf', 120, 'application/pdf'),
            'nomor_nota' => '188/Bid.I/VII/2026',
            'tanggal_nota' => '2026-11-12',
            'hal' => 'Penugasan Ketua Harian',
            'lokasi_dinas' => 'Gedung Karsa Lt. 1 Pusat Informasi Transportasi',
            'keperluan' => 'Penugasan Ketua Harian dan Supervisor',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-11-13',
            'tanggal_selesai' => '2026-11-13',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawai1->id]],
        ])->assertRedirect(route('portal.nota-dinas'));

        $singleNota = NotaDinas::where('nomor_nota', '188/Bid.I/VII/2026')->firstOrFail();

        // Pegawai lain tidak berhak mengakses PDF milik user1
        $this->actingAs($otherUser)->get(route('surat-tugas.pdf', $singleNota->id))->assertForbidden();

        $singlePdfRes = $this->actingAs($user1)->get(route('surat-tugas.pdf', $singleNota->id));
        $singlePdfRes->assertOk();
        $singleBytes = $singlePdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $singleBytes);
        $this->assertStringContainsString('609.449 935.433', $singleBytes);
        preg_match_all('/\/Type\s*\/Page\b/', $singleBytes, $singlePages);
        $this->assertCount(1, $singlePages[0]);

        // 3. Pengajuan 3 pegawai -> PDF otomatis 2 halaman (Halaman 1 Daftar Terlampir + Halaman 2 Lampiran)
        $this->actingAs($user2)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('dasar-3.pdf', 120, 'application/pdf'),
            'nomor_nota' => '209/Bid.I/XI/2026',
            'tanggal_nota' => '2026-11-30',
            'hal' => 'Permohonan Penerbitan Surat Tugas Monitoring dan Evaluasi',
            'lokasi_dinas' => 'Sekretaris Badan Pendidikan dan Pelatihan Keuangan Jl. Purnawarman No 99 Jakarta Selatan',
            'keperluan' => 'Monitoring dan Evaluasi bagi Penerima Beasiswa Program Rintisan Gelar',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-11',
            'pegawai_ditugaskan' => [
                ['pegawai_id' => $pegawai1->id],
                ['pegawai_id' => $pegawai2->id],
                ['pegawai_id' => $pegawai3->id],
            ],
        ])->assertRedirect(route('portal.nota-dinas'));

        $multiNota = NotaDinas::where('nomor_nota', '209/Bid.I/XI/2026')->firstOrFail();
        $multiPdfRes = $this->actingAs($user2)->get(route('surat-tugas.pdf', $multiNota->id));
        $multiPdfRes->assertOk();
        $multiBytes = $multiPdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $multiBytes);
        $this->assertStringContainsString('609.449 935.433', $multiBytes);
        preg_match_all('/\/Type\s*\/Page\b/', $multiBytes, $multiPages);
        $this->assertCount(2, $multiPages[0]);

        // 4. Pengajuan tanpa nomor surat (opsional) tetap berhasil disimpan dan menghasilkan PDF
        $this->actingAs($user1)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('dasar-kosong.pdf', 120, 'application/pdf'),
            'nomor_nota' => '',
            'tanggal_nota' => '2026-12-22',
            'hal' => 'Penugasan Tanpa Nomor Awal',
            'lokasi_dinas' => 'Bogor',
            'keperluan' => 'Koordinasi Internal',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-23',
            'tanggal_selesai' => '2026-12-23',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawai1->id]],
        ])->assertRedirect(route('portal.nota-dinas'));

        $tanpaNomor = NotaDinas::where('hal', 'Penugasan Tanpa Nomor Awal')->firstOrFail();
        $this->assertNull($tanpaNomor->nomor_nota);
        $tanpaNomorPdf = $this->actingAs($user1)->get(route('surat-tugas.pdf', $tanpaNomor->id));
        $tanpaNomorPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $tanpaNomorPdf->getContent());

        // 5. Preview Draft PDF dengan nomor surat "585", tanggal "2026-12-02", dan Perihal teks panjang multi-baris (>255 karakter)
        $longPerihal = "Nota Dinas Kepala Bidang Perencanaan Pengembangan Kompetensi SDM Aparatur Nomor: 209/Bid.I/XI/2026 Tanggal 30 November 2026 Hal Permohonan Penerbitan Surat Tugas Monitoring dan Evaluasi Institut Teknologi Sepuluh November;\nDaftar Isian Pelaksanaan Anggaran (DIPA) Pusat Pengembangan SDM Aparatur Perhubungan Tahun Anggaran 2026 Nomor : SP DIPA-022.12.1.440006/2026, Tanggal 14 Desember 2025 pada Mata Anggaran 4626.EBC.954.052.B.524111;";

        $this->actingAs($user1)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('dasar-panjang.pdf', 120, 'application/pdf'),
            'nomor_nota' => '585',
            'tanggal_nota' => '2026-12-02',
            'hal' => $longPerihal,
            'lokasi_dinas' => 'Jakarta Selatan',
            'keperluan' => 'Monitoring dan Evaluasi',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-11',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawai1->id], ['pegawai_id' => $pegawai2->id]],
        ])->assertRedirect(route('portal.nota-dinas'));

        $this->assertDatabaseHas('nota_dinas', ['nomor_nota' => '585', 'hal' => $longPerihal]);

        $renderedHtml = view('surat-tugas.pdf', [
            'nomorSurat' => '585',
            'tahunSurat' => '2026',
            'bulanTahunSurat' => 'Desember 2026',
            'tanggalSuratLengkap' => '2 Desember 2026',
            'dasarItems' => explode("\n", $longPerihal),
            'lokasiDinas' => 'Jakarta',
            'keperluan' => 'Rapat Evaluasi',
            'berkendara' => 'Pribadi',
            'rentangTanggal' => '09 Desember 2026 s/d 11 Desember 2026',
            'tanggalMulaiShort' => '09-Des-26',
            'tanggalSelesaiShort' => '11-Des-26',
            'pegawaiList' => [
                ['nama' => $pegawai1->nama, 'nip' => $pegawai1->nip, 'pangkat_gol' => 'Pembina (IV/a)', 'jabatan' => $pegawai1->jabatan],
                ['nama' => $pegawai2->nama, 'nip' => $pegawai2->nip, 'pangkat_gol' => 'Penata Muda (III/a)', 'jabatan' => $pegawai2->jabatan],
            ],
        ])->render();
        $this->assertStringContainsString('Nomor ST-PPSDMAP 585 Tahun 2026', $renderedHtml);
        $this->assertStringContainsString('ST-PPSDMAP 585 Tahun 2026', $renderedHtml);
        $this->assertStringContainsString('Bogor, 2 Desember 2026', $renderedHtml);
        $this->assertStringContainsString('Daftar Isian Pelaksanaan Anggaran (DIPA)', $renderedHtml);
        $this->assertStringContainsString('font-family: "Bookman Old Style"', $renderedHtml);
        $this->assertStringContainsString('line-height: 1.0;', $renderedHtml);
        $this->assertStringContainsString('font-size: 12pt;', $renderedHtml);
        $this->assertStringContainsString('font-size: 11pt;', $renderedHtml);
        $this->assertSame(2, substr_count($renderedHtml, '2 Desember 2026'));

        $draftRes = $this->actingAs($user1)->post(route('surat-tugas.preview-pdf'), [
            'nomor_nota' => '585',
            'tanggal_nota' => '2026-12-02',
            'hal' => $longPerihal,
            'lokasi_dinas' => 'Jakarta',
            'keperluan' => 'Rapat Evaluasi',
            'berkendara' => 'Pribadi',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-11',
            'pegawai_ditugaskan' => [
                ['pegawai_id' => $pegawai1->id],
                ['pegawai_id' => $pegawai2->id],
            ],
        ]);
        $draftRes->assertOk();
        $draftBytes = $draftRes->getContent();
        $this->assertStringStartsWith('%PDF-', $draftBytes);
        preg_match_all('/\/Type\s*\/Page\b/', $draftBytes, $draftPages);
        $this->assertCount(2, $draftPages[0]);
    }

    public function test_admin_can_upload_update_and_reset_custom_kop_pdf_template(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'superadmin',
            'status' => 'aktif',
        ]);
        [$pegawai1, $pegawaiUser] = $this->createPegawaiUser('Pegawai Biasa', '199001012019011001');
        $pegawai1->update(['gol' => 'III/a', 'jabatan' => 'Analis SDM']);
        [$pegawai2] = $this->createPegawaiUser('Rekan Pegawai', '199102022020012002');
        $pegawai2->update(['gol' => 'III/b', 'jabatan' => 'Pranata Komputer']);

        // Pegawai biasa tidak boleh upload/reset template kop PDF
        $this->actingAs($pegawaiUser)->post(route('persuratan.kop-surat.store'), [])->assertForbidden();
        $this->actingAs($pegawaiUser)->delete(route('persuratan.kop-surat.destroy'))->assertForbidden();

        // Admin upload file PDF kop + hasil render halaman 1 JPEG
        $pdfFile = UploadedFile::fake()->create('kop-ppsdmap-f4.pdf', 180, 'application/pdf');
        $validJpgBytes = (string) file_get_contents(public_path('images/kop-kemenhub.jpg'));
        $bgFile = UploadedFile::fake()->createWithContent('template-kop-bg.jpg', $validJpgBytes);

        $this->actingAs($admin)->post(route('persuratan.kop-surat.store'), [
            'kop_pdf' => $pdfFile,
            'kop_bg_image' => $bgFile,
            'content_top_mm' => 48,
            'content_bottom_mm' => 24,
        ])->assertRedirect(route('persuratan.nota-dinas'))
          ->assertSessionHas('success');

        $this->assertTrue(Storage::disk('public')->exists('kop-surat/template-kop.pdf'));
        $this->assertTrue(Storage::disk('public')->exists('kop-surat/template-kop-bg.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('kop-surat/config.json'));

        // Halaman Admin menampilkan status Kop PDF Aktif
        $adminPage = $this->actingAs($admin)->get(route('persuratan.nota-dinas'));
        $adminPage->assertOk();
        $this->assertTrue($adminPage->viewData('kopTemplate')['has_custom']);
        $this->assertSame('kop-ppsdmap-f4.pdf', $adminPage->viewData('kopTemplate')['original_name']);
        $this->assertSame(48, $adminPage->viewData('kopTemplate')['content_top_mm']);

        // Admin dapat memperbarui jarak atas saja tanpa upload ulang file PDF
        $this->actingAs($admin)->post(route('persuratan.kop-surat.store'), [
            'content_top_mm' => 52,
            'content_bottom_mm' => 25,
        ])->assertRedirect(route('persuratan.nota-dinas'));

        $updatedPage = $this->actingAs($admin)->get(route('persuratan.nota-dinas'));
        $this->assertSame(52, $updatedPage->viewData('kopTemplate')['content_top_mm']);

        // Generate PDF Surat Tugas 1 pegawai & 2 pegawai memakai latar template Kop PDF (F4)
        $draft1 = $this->actingAs($pegawaiUser)->post(route('surat-tugas.preview-pdf'), [
            'nomor_nota' => '10/ST/2026',
            'tanggal_nota' => '2026-12-21',
            'hal' => 'Uji Kop PDF Kustom',
            'lokasi_dinas' => 'Jakarta',
            'keperluan' => 'Koordinasi',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-22',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawai1->id]],
        ]);
        $draft1->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $draft1->getContent(), $p1);
        $this->assertCount(1, $p1[0]);

        $draft2 = $this->actingAs($pegawaiUser)->post(route('surat-tugas.preview-pdf'), [
            'nomor_nota' => '11/ST/2026',
            'tanggal_nota' => '2026-12-21',
            'hal' => 'Uji Kop PDF Kustom Lampiran',
            'lokasi_dinas' => 'Jakarta',
            'keperluan' => 'Koordinasi',
            'berkendara' => 'Umum',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawai1->id], ['pegawai_id' => $pegawai2->id]],
        ]);
        $draft2->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $draft2->getContent(), $p2);
        $this->assertCount(2, $p2[0]);

        // Admin dapat reset kembali ke Kop Default
        $this->actingAs($admin)->delete(route('persuratan.kop-surat.destroy'))
            ->assertRedirect(route('persuratan.nota-dinas'))
            ->assertSessionHas('success');

        $this->assertFalse(Storage::disk('public')->exists('kop-surat/config.json'));
        $resetPage = $this->actingAs($admin)->get(route('persuratan.nota-dinas'));
        $this->assertFalse($resetPage->viewData('kopTemplate')['has_custom']);
    }
}
