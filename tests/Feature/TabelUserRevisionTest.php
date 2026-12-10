<?php

namespace Tests\Feature;

use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;
use App\Models\DynamicTableRow;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TabelUserRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
        ]);
    }

    private function createPegawaiAccount(string $nip = '199001012020011001'): array
    {
        $pegawai = Pegawai::create([
            'nama' => 'Budi Santoso',
            'nip' => $nip,
            'jabatan' => 'Analis SDM',
            'unit_kerja' => 'Bagian Umum',
            'status' => 'PNS',
        ]);

        $user = User::factory()->create([
            'name' => $pegawai->nama,
            'nip' => $nip,
            'pegawai_id' => $pegawai->id,
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);

        return [$pegawai, $user];
    }

    public function test_admin_can_create_table_with_only_nama_then_add_document_names(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('tabel-user.store'), [
            'nama' => 'Dokumen Tahun 2026',
        ]);

        $response->assertRedirect();
        $table = DynamicTable::with('columns')->first();
        $this->assertNotNull($table);
        $this->assertSame('Dokumen Tahun 2026', $table->nama);
        $this->assertSame([], $table->getDocumentNames());

        $namaCol = $table->getNamaDokumenColumn();
        $deskripsiCol = $table->getDeskripsiColumn();
        $fileCol = $table->getFileColumn();

        $this->assertSame('dropdown', $namaCol->tipe);
        $this->assertSame('teks_panjang', $deskripsiCol->tipe);
        $this->assertSame('upload_file', $fileCol->tipe);
        $this->assertSame('10', $fileCol->opsi);

        $updateRes = $this->actingAs($admin)->put(route('tabel-user.update', $table->id), [
            'nama' => 'Dokumen Tahun 2026',
            'is_active' => '1',
            'documents' => [
                ['old_nama' => '', 'nama' => 'SK CPNS'],
                ['old_nama' => '', 'nama' => 'SK PNS'],
                ['old_nama' => '', 'nama' => 'Ijazah'],
            ],
        ]);
        $updateRes->assertRedirect();
        $table->refresh();
        $this->assertSame(['SK CPNS', 'SK PNS', 'Ijazah'], $table->getDocumentNames());

        $indexRes = $this->actingAs($admin)->get(route('tabel-user.index', ['tabel_id' => $table->id]));
        $indexRes->assertOk();
        $indexRes->assertSee('Dokumen Tahun 2026');
        $indexRes->assertSee('Maks. 10 MB');
        $indexRes->assertDontSee('Daftar Nama Dokumen (Dropdown Pegawai)');
    }

    public function test_admin_renaming_document_name_updates_existing_pegawai_rows(): void
    {
        $admin = $this->createAdmin();
        [$pegawai, $user] = $this->createPegawaiAccount();

        $table = DynamicTable::create([
            'nama' => 'Dokumen Tahun 2026',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $cols = $table->syncCanonicalColumns(['Dokumen Lama', 'Dokumen Dua']);

        $row = DynamicTableRow::create([
            'dynamic_table_id' => $table->id,
            'user_id' => $user->id,
            'pegawai_id' => $pegawai->id,
            'values' => [
                $cols['nama']->id => 'Dokumen Lama',
                $cols['deskripsi']->id => 'Keterangan lama',
                $cols['file']->id => null,
            ],
            'status' => 'terverifikasi',
        ]);

        $response = $this->actingAs($admin)->put(route('tabel-user.update', $table->id), [
            'nama' => 'Dokumen Tahun 2026',
            'is_active' => '1',
            'documents' => [
                ['old_nama' => 'Dokumen Lama', 'nama' => 'Dokumen Baru'],
                ['old_nama' => 'Dokumen Dua', 'nama' => 'Dokumen Dua'],
            ],
        ]);

        $response->assertRedirect();
        $table->refresh();
        $row->refresh();

        $this->assertSame(['Dokumen Baru', 'Dokumen Dua'], $table->getDocumentNames());
        $this->assertSame('Dokumen Baru', $row->values[$cols['nama']->id]);
        $this->assertSame('Keterangan lama', $row->values[$cols['deskripsi']->id]);
    }

    public function test_pegawai_uploads_separate_deskripsi_and_file_per_nama_dokumen_with_10mb_limit(): void
    {
        Storage::fake('public');
        [$pegawai, $user] = $this->createPegawaiAccount();

        $table = DynamicTable::create([
            'nama' => 'Berkas Kepegawaian',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $cols = $table->syncCanonicalColumns(['SK CPNS', 'SK PNS']);
        $namaColId = $cols['nama']->id;
        $deskripsiColId = $cols['deskripsi']->id;
        $fileColId = $cols['file']->id;

        // 1. Pegawai upload untuk SK CPNS (berhasil, single file)
        $res1 = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Deskripsi khusus SK CPNS',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-cpns.pdf', 2048, 'application/pdf'),
        ]);
        $res1->assertRedirect(route('portal.dokumen'));
        $res1->assertSessionHasNoErrors();

        // 2. Pegawai upload untuk SK PNS pada tabel yang sama (harus menjadi baris terpisah)
        $res2 = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK PNS',
                $deskripsiColId => 'Deskripsi khusus SK PNS',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-pns.pdf', 10240, 'application/pdf'), // tepat 10 MB
        ]);
        $res2->assertRedirect(route('portal.dokumen'));
        $res2->assertSessionHasNoErrors();

        // Pastikan ada 2 baris terpisah, tidak saling menimpa
        $rows = DynamicTableRow::where('dynamic_table_id', $table->id)
            ->where('pegawai_id', $pegawai->id)
            ->get();
        $this->assertCount(2, $rows);

        $cpnsRow = $rows->first(fn($r) => $r->values[$namaColId] === 'SK CPNS');
        $pnsRow = $rows->first(fn($r) => $r->values[$namaColId] === 'SK PNS');

        $this->assertNotNull($cpnsRow);
        $this->assertNotNull($pnsRow);
        $this->assertSame('Deskripsi khusus SK CPNS', $cpnsRow->values[$deskripsiColId]);
        $this->assertSame('Deskripsi khusus SK PNS', $pnsRow->values[$deskripsiColId]);
        $this->assertSame('sk-cpns.pdf', $cpnsRow->values[$fileColId]['original_name']);
        $this->assertSame('sk-pns.pdf', $pnsRow->values[$fileColId]['original_name']);
        $oldCpnsPath = $cpnsRow->values[$fileColId]['file_path'];

        // 2b. Edit dan upload file baru untuk SK CPNS harus MENAMBAH file (append), bukan mengganti file lama
        $resAppend = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'row_id' => $cpnsRow->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Deskripsi CPNS revisi',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-cpns-v2.pdf', 1024, 'application/pdf'),
        ]);
        $resAppend->assertRedirect(route('portal.dokumen'));
        $cpnsRow->refresh();

        $cpnsFiles = DynamicTableRow::extractFilesList($cpnsRow->values[$fileColId]);
        $this->assertCount(2, $cpnsFiles);
        $this->assertSame(['sk-cpns.pdf', 'sk-cpns-v2.pdf'], array_column($cpnsFiles, 'original_name'));
        $this->assertSame('Deskripsi CPNS revisi', $cpnsRow->values[$deskripsiColId]);
        Storage::disk('public')->assertExists($oldCpnsPath);
        Storage::disk('public')->assertExists($cpnsFiles[1]['file_path']);

        // 2c. Menghapus 1 file tertentu lewat remove_files sambil tetap mempertahankan file lainnya
        $resRemoveOne = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'row_id' => $cpnsRow->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Deskripsi CPNS revisi',
            ],
            'remove_files' => [
                $fileColId => [$oldCpnsPath],
            ],
        ]);
        $resRemoveOne->assertRedirect(route('portal.dokumen'));
        $cpnsRow->refresh();
        $afterRemoveFiles = DynamicTableRow::extractFilesList($cpnsRow->values[$fileColId]);
        $this->assertCount(1, $afterRemoveFiles);
        $this->assertSame('sk-cpns-v2.pdf', $afterRemoveFiles[0]['original_name']);
        Storage::disk('public')->assertMissing($oldCpnsPath);

        // 3. Cek halaman portal dokumen menampilkan layout berkelompok (rowspan=2, 1 tombol Edit, tanpa Hapus)
        $portalView = $this->actingAs($user)->get(route('portal.dokumen'));
        $portalView->assertOk();
        $portalView->assertSee('rowspan="2"', false);
        $portalView->assertSee('w-full max-w-[316px] pl-4 py-4 border-t border-slate-200', false);
        $this->assertSame(3, substr_count($portalView->getContent(), 'py-4 border-t border-slate-200'));
        $portalView->assertSee('openEditTable(' . $table->id . ')', false);
        $portalView->assertDontSee('Semua nama dokumen pada tabel ini sudah diisi.', false);
        $portalView->assertSee('const addOpts = [...allOpts];', false);
        $portalView->assertDontSee('allOpts.filter(opt => !filledMap[opt])', false);
        $portalView->assertDontSee('portal.dokumen.destroy');
        $portalView->assertSee('id="berkasPreviewModal"', false);
        $portalView->assertSee('openPreviewModal(', false);
        $portalView->assertSee('openPreviewModal(storageBaseUrl', false);
        $portalView->assertSee('createBerkasPreviewState', false);
        $portalView->assertSee('kolom_file_name_', false);
        $portalView->assertSee('<template x-if="modalMode === \'add\'">', false);
        $portalView->assertSee('sm:grid-cols-2', false);
        $portalView->assertDontSee('hover:underline', false);
        $portalView->assertDontSee('target="_blank"', false);
        $portalView->assertSee('SK CPNS');
        $portalView->assertSee('Deskripsi CPNS revisi');
        $portalView->assertSee('sk-cpns-v2.pdf');
        $portalView->assertSee('SK PNS');
        $portalView->assertSee('Deskripsi khusus SK PNS');
        $portalView->assertSee('sk-pns.pdf');

        // 4. Upload > 10 MB harus ditolak validasi
        $oversizeRes = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'File terlalu besar',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('terlalu-besar.pdf', 10241, 'application/pdf'),
        ]);
        $oversizeRes->assertSessionHasErrors(["kolom_file_{$fileColId}"]);

        // 5. Nama dokumen di luar daftar dropdown admin harus ditolak
        $invalidDocRes = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'Dokumen Liar',
                $deskripsiColId => 'Harus ditolak',
            ],
        ]);
        $invalidDocRes->assertSessionHasErrors(["kolom.{$namaColId}"]);
    }

    public function test_admin_verifikasi_show_and_update_works_independently_per_nama_dokumen(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        [$pegawai, $user] = $this->createPegawaiAccount('199002022020012002');

        $table = DynamicTable::create([
            'nama' => 'Dokumen Diklat',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $cols = $table->syncCanonicalColumns(['Sertifikat A', 'Sertifikat B']);
        $namaColId = $cols['nama']->id;
        $deskripsiColId = $cols['deskripsi']->id;
        $fileColId = $cols['file']->id;

        // Admin menambahkan Sertifikat A untuk pegawai
        $resA = $this->actingAs($admin)->put(route('verifikasi-dokumen.update', $pegawai->id), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'Sertifikat A',
                $deskripsiColId => 'Desc A',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sertifikat-a.pdf', 500, 'application/pdf'),
        ]);
        $resA->assertRedirect(route('verifikasi-dokumen.show', $pegawai->id));
        $resA->assertSessionHasNoErrors();

        // Admin menambahkan Sertifikat B untuk pegawai
        $resB = $this->actingAs($admin)->put(route('verifikasi-dokumen.update', $pegawai->id), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'Sertifikat B',
                $deskripsiColId => 'Desc B',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sertifikat-b.pdf', 600, 'application/pdf'),
        ]);
        $resB->assertRedirect(route('verifikasi-dokumen.show', $pegawai->id));

        // Admin edit Sertifikat A dengan upload file tambahan -> harus bertambah jadi 2 file
        $rowABefore = DynamicTableRow::where('pegawai_id', $pegawai->id)
            ->get()
            ->first(fn($r) => $r->values[$namaColId] === 'Sertifikat A');

        $resA2 = $this->actingAs($admin)->put(route('verifikasi-dokumen.update', $pegawai->id), [
            'dynamic_table_id' => $table->id,
            'row_id' => $rowABefore->id,
            'kolom' => [
                $namaColId => 'Sertifikat A',
                $deskripsiColId => 'Desc A',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sertifikat-a-tambahan.pdf', 400, 'application/pdf'),
        ]);
        $resA2->assertRedirect(route('verifikasi-dokumen.show', $pegawai->id));
        $rowABefore->refresh();
        $rowAFiles = DynamicTableRow::extractFilesList($rowABefore->values[$fileColId]);
        $this->assertCount(2, $rowAFiles);
        $this->assertSame(['sertifikat-a.pdf', 'sertifikat-a-tambahan.pdf'], array_column($rowAFiles, 'original_name'));

        $showRes = $this->actingAs($admin)->get(route('verifikasi-dokumen.show', $pegawai->id));
        $showRes->assertOk();
        $showRes->assertSee('rowspan="2"', false);
        $showRes->assertSee('w-full max-w-[316px] pl-4 py-4 border-t border-slate-200', false);
        $this->assertSame(3, substr_count($showRes->getContent(), 'py-4 border-t border-slate-200'));
        $showRes->assertSee('openEditTable(' . $table->id . ')', false);
        $showRes->assertSee('Hapus Sertifikat A');
        $showRes->assertSee('Hapus Sertifikat B');
        $showRes->assertSee('confirmDeleteRow(', false);
        $showRes->assertSee('Apakah file dokumen ini mau dihapus?');
        $showRes->assertSee('Ya, Hapus');
        $showRes->assertDontSee('Semua nama dokumen pada tabel ini sudah diisi.', false);
        $showRes->assertSee('const addOpts = [...allOpts];', false);
        $showRes->assertDontSee('allOpts.filter(opt => !filledMap[opt])', false);
        $showRes->assertSee('id="berkasPreviewModal"', false);
        $showRes->assertSee('openPreviewModal(', false);
        $showRes->assertSee('openPreviewModal(storageBaseUrl', false);
        $showRes->assertSee('createBerkasPreviewState', false);
        $showRes->assertSee('kolom_file_name_', false);
        $showRes->assertSee('<template x-if="modalMode === \'add\'">', false);
        $showRes->assertSee('sm:grid-cols-2', false);
        $showRes->assertDontSee('hover:underline', false);
        $showRes->assertDontSee('target="_blank"', false);
        $showRes->assertDontSee('return confirm(', false);
        $showRes->assertSee('Sertifikat A');
        $showRes->assertSee('Desc A');
        $showRes->assertSee('sertifikat-a.pdf');
        $showRes->assertSee('Sertifikat B');
        $showRes->assertSee('Desc B');
        $showRes->assertSee('sertifikat-b.pdf');

        // Hapus Sertifikat A oleh admin via route destroy -> Sertifikat B tetap aman & seluruh file A terhapus
        $rowA = DynamicTableRow::where('pegawai_id', $pegawai->id)
            ->get()
            ->first(fn($r) => $r->values[$namaColId] === 'Sertifikat A');
        $fileAPaths = array_column(DynamicTableRow::extractFilesList($rowA->values[$fileColId]), 'file_path');

        $delRes = $this->actingAs($admin)->delete(route('verifikasi-dokumen.destroy', $rowA->id));
        $delRes->assertRedirect();
        foreach ($fileAPaths as $p) {
            Storage::disk('public')->assertMissing($p);
        }

        $remaining = DynamicTableRow::where('pegawai_id', $pegawai->id)->get();
        $this->assertCount(1, $remaining);
        $this->assertSame('Sertifikat B', $remaining->first()->values[$namaColId]);
    }

    public function test_pegawai_dokumen_is_shared_across_employees_while_admin_verifikasi_stays_separate(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        [$pegawaiA, $userA] = $this->createPegawaiAccount('199101012020011001');
        [$pegawaiB, $userB] = $this->createPegawaiAccount('199202022020012002');

        $table = DynamicTable::create([
            'nama' => 'Dokumen Bersama',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $cols = $table->syncCanonicalColumns(['SK CPNS', 'SK PNS']);
        $namaColId = $cols['nama']->id;
        $deskripsiColId = $cols['deskripsi']->id;
        $fileColId = $cols['file']->id;

        // 1. Pegawai A menginput SK CPNS
        $this->actingAs($userA)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Input oleh Pegawai A',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-cpns-a.pdf', 512, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        // 2. Pegawai B melihat dokumen yang diinput Pegawai A di menu dokumen pegawai
        $viewB1 = $this->actingAs($userB)->get(route('portal.dokumen'));
        $viewB1->assertOk();
        $viewB1->assertSee('SK CPNS');
        $viewB1->assertSee('Input oleh Pegawai A');
        $viewB1->assertSee('sk-cpns-a.pdf');

        $sharedRow = DynamicTableRow::where('dynamic_table_id', $table->id)->firstOrFail();

        // 3. Pegawai B mengedit SK CPNS milik bersama (ubah deskripsi + tambah file baru)
        //    -> Tersimpan pada baris milik Pegawai B sendiri sehingga di Admin Verifikasi tetap terpisah!
        $this->actingAs($userB)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'row_id' => $sharedRow->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Diedit oleh Pegawai B',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-cpns-b.pdf', 512, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        // Pegawai A tetap punya baris miliknya sendiri (1 file: sk-cpns-a.pdf)
        // Pegawai B kini punya baris miliknya sendiri untuk SK CPNS (1 file: sk-cpns-b.pdf)
        $rowA = DynamicTableRow::where('dynamic_table_id', $table->id)->where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $rowB = DynamicTableRow::where('dynamic_table_id', $table->id)->where('pegawai_id', $pegawaiB->id)->firstOrFail();
        $this->assertCount(1, DynamicTableRow::extractFilesList($rowA->values[$fileColId]));
        $this->assertCount(1, DynamicTableRow::extractFilesList($rowB->values[$fileColId]));

        // 4. Pegawai B menambah SK PNS
        $this->actingAs($userB)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK PNS',
                $deskripsiColId => 'Input oleh Pegawai B',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-pns-b.pdf', 512, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        // 5. Di Portal Pegawai (Pegawai A maupun Pegawai B), data tampil gabungan sebagai 1 entri per Nama Dokumen
        $viewA = $this->actingAs($userA)->get(route('portal.dokumen'));
        $viewA->assertOk();
        $viewA->assertSee('rowspan="2"', false);
        $viewA->assertSee('Diedit oleh Pegawai B');
        $viewA->assertSee('sk-cpns-a.pdf');
        $viewA->assertSee('sk-cpns-b.pdf');
        $viewA->assertSee('SK PNS');
        $viewA->assertSee('Input oleh Pegawai B');
        $viewA->assertSee('sk-pns-b.pdf');

        // 6. Di Admin Verifikasi, tampilan tetap terpisah sesuai penginput masing-masing pegawai
        $adminViewA = $this->actingAs($admin)->get(route('verifikasi-dokumen.show', $pegawaiA->id));
        $adminViewA->assertOk();
        $adminViewA->assertSee('Input oleh Pegawai A');
        $adminViewA->assertSee('sk-cpns-a.pdf');
        $adminViewA->assertDontSee('Diedit oleh Pegawai B');
        $adminViewA->assertDontSee('sk-cpns-b.pdf');
        $adminViewA->assertDontSee('Input oleh Pegawai B');
        $adminViewA->assertDontSee('sk-pns-b.pdf');
        $this->assertCount(1, $adminViewA->viewData('rowsByTable')->get($table->id));

        $adminViewB = $this->actingAs($admin)->get(route('verifikasi-dokumen.show', $pegawaiB->id));
        $adminViewB->assertOk();
        $adminViewB->assertSee('Diedit oleh Pegawai B');
        $adminViewB->assertSee('sk-cpns-b.pdf');
        $adminViewB->assertSee('Input oleh Pegawai B');
        $adminViewB->assertSee('sk-pns-b.pdf');
        $adminViewB->assertDontSee('Input oleh Pegawai A');
        $adminViewB->assertDontSee('sk-cpns-a.pdf');
        $this->assertCount(2, $adminViewB->viewData('rowsByTable')->get($table->id));

        // 7. Pegawai B juga dapat menghapus file milik Pegawai A dari dokumen bersama (via modal edit remove_files) maupun menghapus baris dokumen
        $filesInA = DynamicTableRow::extractFilesList($rowA->values[$fileColId]);
        $filesInB = DynamicTableRow::extractFilesList($rowB->values[$fileColId]);

        $this->actingAs($userB)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'row_id' => $rowB->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Diedit oleh Pegawai B',
            ],
            'remove_files' => [
                $fileColId => [$filesInA[0]['file_path']],
            ],
        ])->assertRedirect(route('portal.dokumen'));
        Storage::disk('public')->assertMissing($filesInA[0]['file_path']);

        $this->actingAs($userB)->delete(route('portal.dokumen.destroy', $rowB->id))->assertRedirect();
        Storage::disk('public')->assertMissing($filesInB[0]['file_path']);
        $this->assertNull(DynamicTableRow::find($rowB->id));
        $this->assertNull(DynamicTableRow::find($rowA->id));

        $viewAAfterDelete = $this->actingAs($userA)->get(route('portal.dokumen'));
        $viewAAfterDelete->assertDontSee('sk-cpns-b.pdf');
        $viewAAfterDelete->assertSee('SK PNS');
    }

    public function test_tambah_dokumen_appends_file_when_nama_dokumen_already_filled(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        [$pegawai, $user] = $this->createPegawaiAccount('199303032020011003');

        $table = DynamicTable::create([
            'nama' => 'Dokumen Tahun 2026',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $cols = $table->syncCanonicalColumns(['RKAKL 2027']);
        $namaColId = $cols['nama']->id;
        $deskripsiColId = $cols['deskripsi']->id;
        $fileColId = $cols['file']->id;

        // 1. Pegawai upload pertama via Tambah Dokumen
        $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'RKAKL 2027',
                $deskripsiColId => 'Contoh deskripsi',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('rkakl-1.pdf', 300, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        // 2. Pegawai upload kedua pada Nama Dokumen yang sama (tanpa row_id seperti modal Tambah)
        $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'RKAKL 2027',
                $deskripsiColId => 'Contoh deskripsi',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('rkakl-2.pdf', 300, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        // 3. Admin upload ketiga pada Nama Dokumen yang sama (tanpa row_id seperti modal Tambah)
        $this->actingAs($admin)->put(route('verifikasi-dokumen.update', $pegawai->id), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'RKAKL 2027',
                $deskripsiColId => 'Contoh deskripsi',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('rkakl-3.pdf', 300, 'application/pdf'),
        ])->assertRedirect(route('verifikasi-dokumen.show', $pegawai->id));

        $rows = DynamicTableRow::where('dynamic_table_id', $table->id)
            ->where('pegawai_id', $pegawai->id)
            ->get();

        $this->assertCount(1, $rows);
        $files = DynamicTableRow::extractFilesList($rows->first()->values[$fileColId]);
        $this->assertSame(['rkakl-1.pdf', 'rkakl-2.pdf', 'rkakl-3.pdf'], array_column($files, 'original_name'));
    }

    public function test_custom_file_name_is_optional_displayed_on_left_and_editable_in_portal_and_admin(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        [$pegawaiA, $userA] = $this->createPegawaiAccount('199404042020011004');
        [$pegawaiB, $userB] = $this->createPegawaiAccount('199505052020012005');

        $table = DynamicTable::create([
            'nama' => 'Dokumen Custom Nama',
            'is_active' => true,
            'urutan' => 1,
        ]);
        $cols = $table->syncCanonicalColumns(['SK Pengangkatan']);
        $namaColId = $cols['nama']->id;
        $deskripsiColId = $cols['deskripsi']->id;
        $fileColId = $cols['file']->id;

        // 1. Pegawai A mengunggah file dengan Nama File kustom
        $this->actingAs($userA)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK Pengangkatan',
                $deskripsiColId => 'Dokumen resmi',
            ],
            "kolom_file_name_{$fileColId}" => 'SK CPNS Resmi 2020',
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('scan-001.pdf', 250, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        // 2. Pegawai B mengunggah file TANPA mengisi Nama File -> fallback pakai original_name
        $this->actingAs($userB)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'kolom' => [
                $namaColId => 'SK Pengangkatan',
                $deskripsiColId => 'Dokumen resmi',
            ],
            "kolom_file_name_{$fileColId}" => '',
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('lampiran-b.pdf', 250, 'application/pdf'),
        ])->assertRedirect(route('portal.dokumen'));

        $portalRes = $this->actingAs($userA)->get(route('portal.dokumen'));
        $portalRes->assertOk();
        $portalRes->assertSee('title="SK CPNS Resmi 2020"', false);
        $portalRes->assertSee('title="lampiran-b.pdf"', false);
        $portalRes->assertDontSee('title="scan-001.pdf"', false);

        // 3. Rename berkas yang sudah ada lewat Edit di Portal Pegawai (oleh Pegawai B)
        $rowA = DynamicTableRow::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $rowB = DynamicTableRow::where('pegawai_id', $pegawaiB->id)->firstOrFail();
        $fileA = DynamicTableRow::extractFilesList($rowA->values[$fileColId])[0];
        $fileB = DynamicTableRow::extractFilesList($rowB->values[$fileColId])[0];

        $this->actingAs($userB)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'row_id' => $rowB->id,
            'kolom' => [
                $namaColId => 'SK Pengangkatan',
                $deskripsiColId => 'Dokumen resmi',
            ],
            'existing_file_paths' => [
                $fileColId => [$fileA['file_path'], $fileB['file_path']],
            ],
            'existing_file_names' => [
                $fileColId => ['SK CPNS Revisi', 'Lampiran Pegawai B'],
            ],
        ])->assertRedirect(route('portal.dokumen'));

        $rowA->refresh();
        $rowB->refresh();
        $this->assertSame('SK CPNS Revisi', DynamicTableRow::extractFilesList($rowA->values[$fileColId])[0]['custom_name']);
        $this->assertSame('Lampiran Pegawai B', DynamicTableRow::extractFilesList($rowB->values[$fileColId])[0]['custom_name']);

        // 4. Admin menambah file dengan Nama File kustom & mengubah nama file yang sudah ada
        $this->actingAs($admin)->put(route('verifikasi-dokumen.update', $pegawaiA->id), [
            'dynamic_table_id' => $table->id,
            'row_id' => $rowA->id,
            'kolom' => [
                $namaColId => 'SK Pengangkatan',
                $deskripsiColId => 'Dokumen resmi',
            ],
            'existing_file_paths' => [
                $fileColId => [$fileA['file_path']],
            ],
            'existing_file_names' => [
                $fileColId => [''],
            ],
            "kolom_file_name_{$fileColId}" => 'Berkas Tambahan Admin',
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('extra-admin.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('verifikasi-dokumen.show', $pegawaiA->id));

        $adminView = $this->actingAs($admin)->get(route('verifikasi-dokumen.show', $pegawaiA->id));
        $adminView->assertOk();
        $adminView->assertSee('title="scan-001.pdf"', false); // dikosongkan -> kembali ke original_name
        $adminView->assertSee('title="Berkas Tambahan Admin"', false);
    }
}
