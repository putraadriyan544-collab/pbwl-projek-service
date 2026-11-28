<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\PersentasePembagianJasa;
use App\Models\Struk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap9MasterDanPelengkapTest extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisi;
    protected Akun $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = Akun::create([
            'nama_pengguna' => 'Owner Admin',
            'username' => 'admin_tahap9',
            'nomor_telepon' => '081299990001',
            'password' => 'secret123',
            'role' => 'admin',
            'id_jabatan' => 5,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        $this->teknisi = Akun::create([
            'nama_pengguna' => 'Teknisi Senior',
            'username' => 'teknisi_tahap9',
            'nomor_telepon' => '081299990002',
            'password' => 'secret123',
            'role' => 'teknisi',
            'id_jabatan' => 3,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        $this->pelanggan = Akun::create([
            'nama_pengguna' => 'Pelanggan Setia',
            'username' => 'pelanggan_tahap9',
            'nomor_telepon' => '081299990003',
            'password' => 'secret123',
            'role' => 'pelanggan',
            'id_jabatan' => 4,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
    }

    /**
     * 1. Admin dapat melihat dan mengupdate persentase pembagian jasa
     */
    public function test_admin_dapat_mengakses_dan_mengubah_pembagian_jasa(): void
    {
        // Akses halaman index pembagian jasa
        $res = $this->actingAs($this->admin)->get(route('master.pembagian_jasa'));
        $res->assertStatus(200);
        $res->assertSee('Pembagian Jasa Service');
        $res->assertSee('Persentase Teknisi');
        $res->assertSee('Persentase Layanan');

        // Update nilai pembagian jasa: Teknisi 75%, Layanan 25% (total 100%)
        $resUpdate = $this->actingAs($this->admin)->put(route('master.pembagian_jasa.update'), [
            'persen_teknisi' => 75,
            'persen_layanan' => 25,
        ]);

        $resUpdate->assertRedirect(route('master.pembagian_jasa'));
        $resUpdate->assertSessionHas('success');

        $this->assertEquals(75, PersentasePembagianJasa::persenTeknisi());
        $this->assertEquals(25, PersentasePembagianJasa::persenLayanan());
    }

    /**
     * 2. Validasi menolak jika total persentase pembagian jasa != 100%
     */
    public function test_update_pembagian_jasa_gagal_jika_total_bukan_100(): void
    {
        $res = $this->actingAs($this->admin)->put(route('master.pembagian_jasa.update'), [
            'persen_teknisi' => 70,
            'persen_layanan' => 20, // total 90%
        ]);

        $res->assertSessionHasErrors('persen_teknisi');
    }

    /**
     * 3. Non-admin dilarang mengakses master pembagian jasa
     */
    public function test_non_admin_dilarang_mengakses_master_pembagian_jasa(): void
    {
        $this->actingAs($this->teknisi)->get(route('master.pembagian_jasa'))->assertStatus(403);
        $this->actingAs($this->pelanggan)->get(route('master.pembagian_jasa'))->assertStatus(403);
    }

    /**
     * 4. Halaman cetak struk berfungsi dengan baik
     */
    public function test_cetak_struk_berhasil_saat_teknisi_ditugaskan(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-NULL-TEK',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Lenovo ThinkPad',
            'keluhan' => 'Keyboard tidak merespon',
            'kondisi_fisik' => 'Lecet pemakaian',
            'jenis_service' => 'ringan',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 150000,
            'wajib_dp' => false,
            'tanggal_masuk' => now(),
        ]);

        $res = $this->actingAs($this->admin)->get(route('struk.cetak', $struk));
        $res->assertStatus(200);
        $res->assertSee('SRV-NULL-TEK');
        $res->assertSee('Lenovo ThinkPad');
    }

    /**
     * 5. Dashboard admin dan laporan menampilkan snapshot struk selesai
     */
    public function test_dashboard_admin_dan_laporan_membaca_snapshot_struk_selesai(): void
    {
        $strukSelesai = Struk::create([
            'kode_service' => 'SRV-SNAP-001',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung A52',
            'keluhan' => 'Mati total',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'selesai',
            'status_pengerjaan' => 'selesai',
            'snap_nominal_jasa' => 80000,
            'snap_pendapatan_layanan' => 60000,
            'snap_pendapatan_teknisi' => 20000,
            'snap_total_yang_harus_dibayar' => 250000,
            'dikunci_pada' => now(),
            'tanggal_masuk' => now(),
        ]);

        $resDashboard = $this->actingAs($this->admin)->get(route('dashboard'));
        $resDashboard->assertStatus(200);
        $resDashboard->assertSee('80.000'); // Pendapatan jasa snapshot

        $resLaporan = $this->actingAs($this->admin)->get(route('laporan.index'));
        $resLaporan->assertStatus(200);
        $resLaporan->assertSee('80.000');
    }
}
