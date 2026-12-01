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

        // 2b. Upload file baru untuk SK CPNS harus menggantikan file lama (1 nama dokumen = 1 file)
        $resReplace = $this->actingAs($user)->post(route('portal.dokumen.upload'), [
            'dynamic_table_id' => $table->id,
            'row_id' => $cpnsRow->id,
            'kolom' => [
                $namaColId => 'SK CPNS',
                $deskripsiColId => 'Deskripsi CPNS revisi',
            ],
            "kolom_file_{$fileColId}" => UploadedFile::fake()->create('sk-cpns-v2.pdf', 1024, 'application/pdf'),
        ]);
        $resReplace->assertRedirect(route('portal.dokumen'));
        $cpnsRow->refresh();
        $this->assertSame('sk-cpns-v2.pdf', $cpnsRow->values[$fileColId]['original_name']);
        $this->assertSame('Deskripsi CPNS revisi', $cpnsRow->values[$deskripsiColId]);
        Storage::disk('public')->assertMissing($oldCpnsPath);

        // 3. Cek halaman portal dokumen menampilkan layout berkelompok (rowspan=2, 1 tombol Edit, tanpa Hapus)
        $portalView = $this->actingAs($user)->get(route('portal.dokumen'));
        $portalView->assertOk();
        $portalView->assertSee('rowspan="2"', false);
        $portalView->assertSee('openEditTable(' . $table->id . ')', false);
        $portalView->assertDontSee('portal.dokumen.destroy');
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

        $showRes = $this->actingAs($admin)->get(route('verifikasi-dokumen.show', $pegawai->id));
        $showRes->assertOk();
        $showRes->assertSee('rowspan="2"', false);
        $showRes->assertSee('openEditTable(' . $table->id . ')', false);
        $showRes->assertSee('Hapus Sertifikat A');
        $showRes->assertSee('Hapus Sertifikat B');
        $showRes->assertSee('Sertifikat A');
        $showRes->assertSee('Desc A');
        $showRes->assertSee('sertifikat-a.pdf');
        $showRes->assertSee('Sertifikat B');
        $showRes->assertSee('Desc B');
        $showRes->assertSee('sertifikat-b.pdf');

        // Hapus Sertifikat A oleh pegawai -> Sertifikat B tetap aman
        $rowA = DynamicTableRow::where('pegawai_id', $pegawai->id)
            ->get()
            ->first(fn($r) => $r->values[$namaColId] === 'Sertifikat A');

        $delRes = $this->actingAs($user)->delete(route('portal.dokumen.destroy', $rowA->id));
        $delRes->assertRedirect();

        $remaining = DynamicTableRow::where('pegawai_id', $pegawai->id)->get();
        $this->assertCount(1, $remaining);
        $this->assertSame('Sertifikat B', $remaining->first()->values[$namaColId]);
    }
}
