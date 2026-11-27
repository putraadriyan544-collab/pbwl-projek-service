<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Jabatan;
use App\Models\Struk;
use App\Services\AkunService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class Tahap2AuthRoleAkunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_successful_with_plain_text_password(): void
    {
        $response = $this->post('/login', [
            'username' => 'owner@service.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $admin = Akun::where('username', 'owner@service.test')->first();
        $this->assertAuthenticatedAs($admin);

        // Pastikan tidak ada rehash otomatis saat login yang mengubah password (Bagian 12)
        $this->assertSame('password', $admin->password);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $response = $this->from('/login')->post('/login', [
            'username' => 'owner@service.test',
            'password' => 'wrong_password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_login_rate_limiting_throttle(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'owner@service.test',
                'password' => 'salah',
            ]);
        }

        // Percobaan ke-6 harus ditolak oleh limiter
        $response = $this->post('/login', [
            'username' => 'owner@service.test',
            'password' => 'salah',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('username'));
    }

    public function test_inactive_account_cannot_login(): void
    {
        $pelanggan = Akun::where('username', 'pelanggan@service.test')->first();
        $pelanggan->update(['aktif' => false]);

        $response = $this->post('/login', [
            'username' => 'pelanggan@service.test',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_wajib_ganti_password_redirects_and_resolves(): void
    {
        $user = Akun::where('username', 'senior@service.test')->first();
        $user->update(['wajib_ganti_password' => true]);

        // Login
        $this->actingAs($user);

        // Akses dashboard harus dialihkan ke halaman ganti password
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('password.ganti'));

        // Lakukan ganti password
        $postResponse = $this->post(route('password.ganti.update'), [
            'password_lama' => 'password',
            'password_baru' => 'newpassword123',
            'password_baru_confirmation' => 'newpassword123',
        ]);

        $postResponse->assertRedirect('/dashboard');
        $this->assertFalse($user->fresh()->wajib_ganti_password);
        $this->assertSame('newpassword123', $user->fresh()->password);

        // Setelah diganti, dashboard dapat diakses
        $dashboardResponse = $this->get('/dashboard');
        $dashboardResponse->assertStatus(200);
    }

    public function test_role_middleware_blocks_unauthorized_access_bfla(): void
    {
        $pelanggan = Akun::where('username', 'pelanggan@service.test')->first();
        $teknisi = Akun::where('username', 'senior@service.test')->first();
        $admin = Akun::where('username', 'owner@service.test')->first();

        // Pelanggan tidak boleh mengakses halaman kelola akun admin
        $this->actingAs($pelanggan)->get('/akun')->assertStatus(403);

        // Teknisi tidak boleh mengakses halaman kelola akun admin
        $this->actingAs($teknisi)->get('/akun')->assertStatus(403);

        // Admin diizinkan mengakses halaman kelola akun
        $this->actingAs($admin)->get('/akun')->assertStatus(200);
    }

    public function test_admin_can_create_new_account(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();

        $response = $this->actingAs($admin)->post('/akun', [
            'nama_pengguna' => 'Teknisi Baru',
            'username' => 'teknisibaru@service.test',
            'nomor_telepon' => '081299998888',
            'role' => 'teknisi',
            'id_jabatan' => 2, // Senior
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('akun.index'));
        $this->assertDatabaseHas('akun', [
            'username' => 'teknisibaru@service.test',
            'role' => 'teknisi',
            'id_jabatan' => 2,
            'wajib_ganti_password' => 1,
        ]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();

        $this->expectException(ValidationException::class);
        app(AkunService::class)->deleteOrDeactivate($admin, $admin);
    }

    public function test_admin_cannot_delete_last_active_admin(): void
    {
        // Hanya ada 1 admin di seeder
        $admin = Akun::where('username', 'owner@service.test')->first();

        // Buat admin kedua sementara
        $admin2 = Akun::create([
            'username' => 'admin2@service.test',
            'nomor_telepon' => '081299991111',
            'password' => 'password',
            'nama_pengguna' => 'Admin Dua',
            'role' => 'admin',
            'id_jabatan' => 5,
            'aktif' => true,
        ]);

        // Hapus admin2 oleh admin1 -> berhasil
        $result = app(AkunService::class)->deleteOrDeactivate($admin, $admin2);
        $this->assertSame('deleted', $result['action']);

        // Sekarang tersisa 1 admin aktif. Mencoba hapus admin1 oleh admin yang dibuat lain -> harus ditolak
        $adminDummy = Akun::create([
            'username' => 'dummy@service.test',
            'nomor_telepon' => '081299992222',
            'password' => 'password',
            'nama_pengguna' => 'Dummy',
            'role' => 'admin',
            'id_jabatan' => 5,
            'aktif' => false,
        ]);

        $this->expectException(ValidationException::class);
        app(AkunService::class)->deleteOrDeactivate($adminDummy, $admin);
    }

    public function test_teknisi_with_active_struk_cannot_be_deactivated(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();
        $senior = Akun::where('username', 'senior@service.test')->first();
        $pelanggan = Akun::where('username', 'pelanggan@service.test')->first();

        // Buat struk aktif untuk teknisi senior
        Struk::create([
            'kode_service' => 'SRV-AKTIF-01',
            'id_pelanggan' => $pelanggan->id,
            'id_admin' => $admin->id,
            'id_teknisi' => $senior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Asus ROG',
            'keluhan' => 'Mati total',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'tanggal_masuk' => now(),
            'perkiraan_biaya' => 500000,
        ]);

        $this->expectException(ValidationException::class);
        app(AkunService::class)->deleteOrDeactivate($admin, $senior);
    }

    public function test_production_environment_blocks_plain_text_provider(): void
    {
        // Ubah environment ke production secara dinamis
        app()->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Mode password teks biasa dilarang pada environment non-local/testing!');

        Auth::attempt([
            'username' => 'owner@service.test',
            'password' => 'password',
        ]);
    }
}
