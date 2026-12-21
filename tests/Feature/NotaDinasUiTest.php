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
        $notaRes->assertSee('Ajukan Nota Dinas');
        $notaRes->assertSee('Feedback Kepala Tim');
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
            'kepada' => 'Plt. Kepala Pusat Pengembangan SDM Aparatur Perhubungan',
            'dari' => 'Kepala Bagian Umum',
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

        // Invalid submission without file & staff
        $invalidRes = $this->actingAs($user)->post(route('portal.nota-dinas.store'), [
            'nomor_nota' => '',
        ]);
        $invalidRes->assertSessionHasErrors(['file_nota', 'nomor_nota', 'tanggal_nota', 'hal', 'kepada', 'dari', 'pegawai_ditugaskan']);

        // Store valid record
        $file = UploadedFile::fake()->create('nota-scan.pdf', 120, 'application/pdf');
        $this->actingAs($user)->post(route('portal.nota-dinas.store'), [
            'file_nota' => $file,
            'nomor_nota' => '51/Bag.1/X/2026',
            'tanggal_nota' => '2026-12-15',
            'hal' => 'Permohonan Tugas',
            'kepada' => 'Kepala Pusat',
            'dari' => 'Kepala Bagian Umum',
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
            'kepada' => 'Kepala Pusat',
            'dari' => 'Kepala Bidang Diklat Manajerial',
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
            'kepada' => 'Kepala Pusat Pengembangan SDM Aparatur Perhubungan',
            'dari' => 'Kepala Bidang Diklat Manajerial',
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
            'kepada' => 'Kepala Pusat',
            'dari' => 'Kepala Bagian Umum',
            'pegawai_ditugaskan' => [['pegawai_id' => $pegawaiA->id]],
        ])->assertRedirect(route('portal.nota-dinas'));

        $this->actingAs($userB)->post(route('portal.nota-dinas.store'), [
            'file_nota' => UploadedFile::fake()->create('nota-b.pdf', 120, 'application/pdf'),
            'nomor_nota' => '20/ND/2026',
            'tanggal_nota' => '2026-12-16',
            'hal' => 'Perjalanan Dinas B',
            'kepada' => 'Kepala Pusat',
            'dari' => 'Kepala Bidang',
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
        $adminRes->assertSee('Ajukan Nota Dinas');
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
            'kepada' => 'Kepala Pusat',
            'dari' => 'Kepala Bagian Umum',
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
            'kepada' => 'Kepala Pusat',
            'dari' => 'Kepegawaian',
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
}
