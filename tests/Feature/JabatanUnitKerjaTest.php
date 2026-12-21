<?php

namespace Tests\Feature;

use App\Models\MasterData;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JabatanUnitKerjaTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'superadmin',
            'status' => 'aktif',
        ]);
    }

    public function test_default_jabatan_unit_kerja_seeded_and_visible_in_master_data(): void
    {
        $admin = $this->createAdmin();

        $defaults = MasterData::where('kategori', 'jabatan_unit_kerja')
            ->orderBy('urutan', 'asc')
            ->pluck('nama')
            ->toArray();

        $this->assertSame(['Kepala Tim', 'Kepala Bagian', 'Kepala Pusat'], $defaults);

        $response = $this->actingAs($admin)->get(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));
        $response->assertOk();
        $response->assertSee('Jabatan Unit Kerja');
        $response->assertSee('Kepala Tim');
        $response->assertSee('Kepala Bagian');
        $response->assertSee('Kepala Pusat');
    }

    public function test_admin_can_crud_jabatan_unit_kerja_in_master_data_and_sync_pegawai(): void
    {
        $admin = $this->createAdmin();

        // Create item in Data Master
        $createRes = $this->actingAs($admin)->post(route('master-data.store'), [
            'kategori' => 'jabatan_unit_kerja',
            'nama' => 'Koordinator Lapangan',
            'urutan' => 4,
            'keterangan' => 'Koordinator tambahan',
        ]);
        $createRes->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));

        $item = MasterData::where('kategori', 'jabatan_unit_kerja')
            ->where('nama', 'Koordinator Lapangan')
            ->first();
        $this->assertNotNull($item);

        // Attach to a Pegawai
        $unit = UnitKerja::create(['nama_unit' => 'Bagian Umum']);
        $pegawai = Pegawai::create([
            'nama' => 'Ahmad Verifikator',
            'nip' => '198501012010011001',
            'jabatan' => 'Analis Kebijakan',
            'unit_kerja' => 'Bagian Umum',
            'unit_kerja_id' => $unit->id,
            'jabatan_unit_kerja' => 'Koordinator Lapangan',
            'status' => 'PNS',
        ]);

        // Deleting while in use should be rejected
        $blockedDelete = $this->actingAs($admin)->delete(route('master-data.destroy', $item->id), [
            'kategori' => 'jabatan_unit_kerja',
        ]);
        $blockedDelete->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));
        $blockedDelete->assertSessionHas('error');
        $this->assertDatabaseHas('master_data', ['id' => $item->id]);

        // Updating name should sync Pegawai.jabatan_unit_kerja
        $updateRes = $this->actingAs($admin)->put(route('master-data.update', $item->id), [
            'kategori' => 'jabatan_unit_kerja',
            'nama' => 'Ketua Tim Kerja',
            'urutan' => 4,
        ]);
        $updateRes->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));

        $this->assertDatabaseHas('pegawais', [
            'id' => $pegawai->id,
            'jabatan_unit_kerja' => 'Ketua Tim Kerja',
        ]);

        // Clearing from pegawai allows deletion
        $pegawai->update(['jabatan_unit_kerja' => null]);
        $deleteRes = $this->actingAs($admin)->delete(route('master-data.destroy', $item->id), [
            'kategori' => 'jabatan_unit_kerja',
        ]);
        $deleteRes->assertRedirect(route('master-data.index', ['tab' => 'jabatan_unit_kerja']));
        $deleteRes->assertSessionHas('success');
        $this->assertDatabaseMissing('master_data', ['id' => $item->id]);
    }

    public function test_admin_can_create_and_update_pegawai_with_optional_jabatan_unit_kerja(): void
    {
        $admin = $this->createAdmin();
        UnitKerja::create(['nama_unit' => 'Bagian Umum']);

        // 1. Create pegawai WITHOUT memilih jabatan_unit_kerja
        $resRegular = $this->actingAs($admin)->post(route('pegawai.store'), [
            'nama' => 'Staf Biasa',
            'nip' => '199001012019011001',
            'jabatan' => 'Pengadministrasi Perkantoran',
            'unit_kerja' => 'Bagian Umum',
            'jabatan_unit_kerja' => '',
            'status' => 'PNS',
        ]);
        $resRegular->assertRedirect(route('pegawai.index'));
        $this->assertDatabaseHas('pegawais', [
            'nip' => '199001012019011001',
            'jabatan_unit_kerja' => null,
        ]);

        // 2. Create pegawai WITH jabatan_unit_kerja = Kepala Tim
        $resVerifier = $this->actingAs($admin)->post(route('pegawai.store'), [
            'nama' => 'Pejabat Tim',
            'nip' => '198202022008011002',
            'jabatan' => 'Analis SDM Aparatur Ahli Muda',
            'unit_kerja' => 'Bagian Umum',
            'jabatan_unit_kerja' => 'Kepala Tim',
            'status' => 'PNS',
        ]);
        $resVerifier->assertRedirect(route('pegawai.index'));

        $verifier = Pegawai::where('nip', '198202022008011002')->firstOrFail();
        $this->assertSame('Kepala Tim', $verifier->jabatan_unit_kerja);

        // 3. Update to Kepala Bagian
        $resUpdate = $this->actingAs($admin)->put(route('pegawai.update', $verifier->id), [
            'nama' => 'Pejabat Tim',
            'nip' => '198202022008011002',
            'jabatan' => 'Kepala Bagian Umum',
            'unit_kerja' => 'Bagian Umum',
            'jabatan_unit_kerja' => 'Kepala Bagian',
            'status' => 'PNS',
        ]);
        $resUpdate->assertRedirect(route('pegawai.index'));
        $this->assertSame('Kepala Bagian', $verifier->fresh()->jabatan_unit_kerja);

        // 4. Verify index page renders Jabatan Unit Kerja column & dropdown without filter dropdown
        $indexRes = $this->actingAs($admin)->get(route('pegawai.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Pejabat Tim');
        $indexRes->assertSee('Kepala Bagian');
        $indexRes->assertDontSee('Semua Jabatan Unit');

        // 5. Update back to empty (tidak memilih)
        $resClear = $this->actingAs($admin)->put(route('pegawai.update', $verifier->id), [
            'nama' => 'Pejabat Tim',
            'nip' => '198202022008011002',
            'jabatan' => 'Kepala Bagian Umum',
            'unit_kerja' => 'Bagian Umum',
            'jabatan_unit_kerja' => '',
            'status' => 'PNS',
        ]);
        $resClear->assertRedirect(route('pegawai.index'));
        $this->assertNull($verifier->fresh()->jabatan_unit_kerja);
    }

    public function test_pegawai_portal_displays_jabatan_unit_kerja(): void
    {
        $pegawai = Pegawai::create([
            'nama' => 'Dr. Murdiyanto',
            'nip' => '196703141992031003',
            'jabatan' => 'Kepala Pusat Pengembangan SDM Aparatur Perhubungan',
            'unit_kerja' => 'Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan',
            'jabatan_unit_kerja' => 'Kepala Pusat',
            'status' => 'PNS',
        ]);

        $user = User::factory()->create([
            'name' => $pegawai->nama,
            'nip' => $pegawai->nip,
            'pegawai_id' => $pegawai->id,
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($user)->get(route('portal.dashboard'));
        $response->assertOk();
        $response->assertSee('Jabatan Unit Kerja');
        $response->assertSee('Kepala Pusat');
    }
}
