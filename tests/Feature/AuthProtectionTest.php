<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login_on_all_application_pages(): void
    {
        $protectedGetRoutes = [
            '/dashboard',
            '/pegawai',
            '/pegawai/export',
            '/master-data',
            '/tabel-user',
            '/verifikasi-dokumen',
            '/verifikasi-dokumen/pegawai/1',
            '/akun-pegawai',
            '/pengguna',
            '/persuratan/nota-dinas',
            '/portal',
            '/portal/dokumen',
        ];

        foreach ($protectedGetRoutes as $uri) {
            $response = $this->get($uri);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_unauthenticated_mutating_and_json_requests_are_rejected(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/pegawai', ['nama' => 'Test'])->assertRedirect(route('login'));
        $this->post('/master-data', ['kategori' => 'golongan', 'nama' => 'III/a'])->assertRedirect(route('login'));
        $this->post('/tabel-user', ['nama' => 'Test'])->assertRedirect(route('login'));
        $this->post('/akun-pegawai/generate-all', [])->assertRedirect(route('login'));
        $this->post('/pengguna', ['name' => 'Test'])->assertRedirect(route('login'));
        $this->post('/persuratan/nota-dinas', [])->assertRedirect(route('login'));
        $this->post('/portal/dokumen', [])->assertRedirect(route('login'));

        $this->getJson('/dashboard')->assertUnauthorized();
    }

    public function test_admin_visiting_dashboard_while_logged_out_logs_in_and_returns_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'superadmin',
            'status' => 'aktif',
        ]);

        // 1. Akses /dashboard tanpa login -> diarahkan ke /login
        $this->get('/dashboard')->assertRedirect(route('login'));

        // 2. Login melalui form /login -> diarahkan kembali ke /dashboard
        $loginResponse = $this->post(route('login.post'), [
            'login' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        $pegawai = Pegawai::create([
            'nama' => 'Budi Santoso',
            'nip' => '199001012020011001',
            'jabatan' => 'Analis SDM',
            'unit_kerja' => 'Bagian Umum',
            'status' => 'PNS',
        ]);

        // 3. Halaman aplikasi dapat diakses setelah login
        $dashboardRes = $this->get('/dashboard');
        $dashboardRes->assertOk();
        $dashboardRes->assertSee('id="genderDonutChart"', false);
        $dashboardRes->assertSee('id="ageDistributionChart"', false);
        $this->assertSame(10, substr_count($dashboardRes->getContent(), 'class="js-animated-bar'));
        $dashboardRes->assertSee('data-target-width="', false);
        $dashboardRes->assertDontSee('$genderStats', false);
        $dashboardRes->assertDontSee('$ageStats', false);
        $this->get('/pegawai')->assertOk();
        $this->get('/master-data')->assertOk();
        $this->get('/tabel-user')->assertOk();
        $this->get('/verifikasi-dokumen/pegawai/' . $pegawai->id)->assertOk();
        $this->get('/akun-pegawai')->assertOk();
        $this->get('/pengguna')->assertOk();
    }

    public function test_pegawai_visiting_dashboard_while_logged_out_redirects_to_portal_after_login(): void
    {
        $pegawai = Pegawai::create([
            'nama' => 'Siti Aminah',
            'nip' => '199205052020012001',
            'jabatan' => 'Analis SDM',
            'unit_kerja' => 'Bagian Umum',
            'status' => 'PNS',
        ]);

        $user = User::factory()->create([
            'name' => $pegawai->nama,
            'email' => 'siti@example.com',
            'nip' => $pegawai->nip,
            'pegawai_id' => $pegawai->id,
            'password' => Hash::make('pegawai123'),
            'role' => 'pegawai',
            'status' => 'aktif',
        ]);

        $this->get('/dashboard')->assertRedirect(route('login'));

        $loginResponse = $this->post(route('login.post'), [
            'login' => $pegawai->nip,
            'password' => 'pegawai123',
        ]);

        $loginResponse->assertRedirect(route('portal.dashboard'));
        $loginResponse->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);

        $this->get('/portal')->assertOk();
        $this->get('/portal/dokumen')->assertOk();
    }
}
