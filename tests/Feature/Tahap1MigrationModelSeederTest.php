<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Diagnosa;
use App\Models\Jabatan;
use App\Models\KategoriKerusakan;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Persetujuan;
use App\Models\Sparepart;
use App\Models\Struk;
use App\Models\TingkatKerumitan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap1MigrationModelSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_populates_all_required_master_data(): void
    {
        // 5 Jabatan
        $this->assertDatabaseCount('jabatan', 5);
        $this->assertDatabaseHas('jabatan', ['id' => 1, 'nama_jabatan' => 'Junior']);
        $this->assertDatabaseHas('jabatan', ['id' => 2, 'nama_jabatan' => 'Senior']);
        $this->assertDatabaseHas('jabatan', ['id' => 3, 'nama_jabatan' => 'Master']);
        $this->assertDatabaseHas('jabatan', ['id' => 4, 'nama_jabatan' => 'Pelanggan Biasa']);
        $this->assertDatabaseHas('jabatan', ['id' => 5, 'nama_jabatan' => 'Owner']);

        // 3 Tingkat Kerumitan
        $this->assertDatabaseCount('tingkat_kerumitan', 3);
        $this->assertDatabaseHas('tingkat_kerumitan', ['id' => 1, 'nama' => 'Ringan', 'tarif' => 35000, 'persentase_jasa' => 20]);
        $this->assertDatabaseHas('tingkat_kerumitan', ['id' => 2, 'nama' => 'Sedang', 'tarif' => 60000, 'persentase_jasa' => 35]);
        $this->assertDatabaseHas('tingkat_kerumitan', ['id' => 3, 'nama' => 'Berat', 'tarif' => 150000, 'persentase_jasa' => 50]);

        // 5 Kategori Kerusakan
        $this->assertDatabaseCount('kategori_kerusakan', 5);
        $this->assertDatabaseHas('kategori_kerusakan', ['kode' => 'CD', 'persen_potongan' => 0, 'penanggung' => 'Toko']);
        $this->assertDatabaseHas('kategori_kerusakan', ['kode' => 'KK', 'persen_potongan' => 0, 'penanggung' => 'Toko']);
        $this->assertDatabaseHas('kategori_kerusakan', ['kode' => 'KU', 'persen_potongan' => 0, 'tampil_pelanggan' => 1, 'ditagihkan' => 1]);
        $this->assertDatabaseHas('kategori_kerusakan', ['kode' => 'KR', 'persen_potongan' => 25, 'penanggung' => 'Teknisi']);
        $this->assertDatabaseHas('kategori_kerusakan', ['kode' => 'KB', 'persen_potongan' => 50, 'penanggung' => 'Teknisi']);

        // Pengaturan
        $this->assertDatabaseCount('pengaturan', 1);
        $this->assertDatabaseHas('pengaturan', [
            'persen_biaya_diagnosa' => 3,
            'diagnosa_bagian_teknisi' => 70,
            'diagnosa_bagian_toko' => 30,
            'jasa_bagian_teknisi' => 70,
            'jasa_bagian_toko' => 30,
        ]);

        // 6 Akun Contoh
        $this->assertDatabaseCount('akun', 6);
        $this->assertDatabaseHas('akun', ['username' => 'owner@service.test', 'role' => 'admin', 'id_jabatan' => 5]);
        $this->assertDatabaseHas('akun', ['username' => 'junior@service.test', 'role' => 'teknisi', 'id_jabatan' => 1]);
        $this->assertDatabaseHas('akun', ['username' => 'senior@service.test', 'role' => 'teknisi', 'id_jabatan' => 2]);
        $this->assertDatabaseHas('akun', ['username' => 'master@service.test', 'role' => 'teknisi', 'id_jabatan' => 3]);
        $this->assertDatabaseHas('akun', ['username' => 'pelanggan@service.test', 'role' => 'pelanggan', 'id_jabatan' => 4]);
        $this->assertDatabaseHas('akun', ['username' => 'pelanggan2@service.test', 'role' => 'pelanggan', 'id_jabatan' => 4]);

        // Sparepart Contoh
        $this->assertDatabaseHas('sparepart', ['nama_sparepart' => 'LCD Samsung A20', 'harga_jual' => 320000, 'stok' => 4]);
        $this->assertDatabaseHas('sparepart', ['nama_sparepart' => 'Baterai Samsung A20', 'harga_jual' => 260000, 'stok' => 2]);
        $this->assertDatabaseHas('sparepart', ['nama_sparepart' => 'Kamera Samsung A20', 'harga_jual' => 100000, 'stok' => 5]);

        // Mutasi Stok Awal
        $this->assertDatabaseHas('mutasi_stok', ['jenis' => 'barang_masuk', 'alasan' => 'Stok awal sistem']);
    }

    public function test_akun_role_helper_methods_and_credentials(): void
    {
        $owner = Akun::where('username', 'owner@service.test')->first();
        $junior = Akun::where('username', 'junior@service.test')->first();
        $pelanggan = Akun::where('username', 'pelanggan@service.test')->first();

        $this->assertTrue($owner->isAdmin());
        $this->assertFalse($owner->isTeknisi());
        $this->assertFalse($owner->isPelanggan());

        $this->assertTrue($junior->isTeknisi());
        $this->assertFalse($junior->isAdmin());
        $this->assertFalse($junior->isPelanggan());

        $this->assertTrue($pelanggan->isPelanggan());
        $this->assertFalse($pelanggan->isAdmin());
        $this->assertFalse($pelanggan->isTeknisi());

        // Password plain-text in dev/testing environment (per section 12)
        $this->assertSame('password', $owner->password);
    }

    public function test_relationships_work_correctly(): void
    {
        $owner = Akun::where('username', 'owner@service.test')->first();
        $senior = Akun::where('username', 'senior@service.test')->first();
        $pelanggan = Akun::where('username', 'pelanggan@service.test')->first();

        // Akun -> Jabatan
        $this->assertInstanceOf(Jabatan::class, $owner->jabatan);
        $this->assertSame('Owner', $owner->jabatan->nama_jabatan);

        // Jabatan -> Akun
        $this->assertNotEmpty($owner->jabatan->akun);

        // Struk creation & relationships
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-001',
            'id_pelanggan' => $pelanggan->id,
            'id_admin' => $owner->id,
            'id_teknisi' => $senior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung A20',
            'keluhan' => 'Layar retak',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'id_kerumitan_usulan' => 2,
            'id_kerumitan' => 2,
            'tarif' => 60000,
            'persentase_jasa' => 35,
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'tanggal_masuk' => now(),
            'perkiraan_biaya' => 432000,
            'wajib_dp' => false,
            'nominal_dp_diminta' => 0,
            'persen_biaya_diagnosa' => 3,
            'diagnosa_bagian_teknisi' => 70,
            'jasa_bagian_teknisi' => 70,
        ]);

        $this->assertInstanceOf(Akun::class, $struk->pelanggan);
        $this->assertSame('pelanggan@service.test', $struk->pelanggan->username);
        $this->assertInstanceOf(Akun::class, $struk->teknisi);
        $this->assertSame('senior@service.test', $struk->teknisi->username);
        $this->assertInstanceOf(Akun::class, $struk->admin);
        $this->assertSame('owner@service.test', $struk->admin->username);
        $this->assertInstanceOf(TingkatKerumitan::class, $struk->kerumitan);
        $this->assertSame('Sedang', $struk->kerumitan->nama);

        // Diagnosa relation
        $diagnosa = Diagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $senior->id,
            'hasil_diagnosa' => 'LCD rusak, baterai drop',
            'catatan_kondisi' => 'Casing lecet dikit',
            'tanggal_diagnosa' => now(),
        ]);

        $this->assertInstanceOf(Diagnosa::class, $struk->fresh()->diagnosa);
        $this->assertSame($diagnosa->id, $struk->fresh()->diagnosa->id);

        // Persetujuan relation
        $persetujuan = Persetujuan::create([
            'id_struk' => $struk->id,
            'versi' => 1,
            'status_pengajuan' => 'aktif',
            'keputusan' => 'menunggu',
            'cara' => 'pelanggan',
            'estimasi_tanpa_ku' => 432000,
            'estimasi_dengan_ku' => 864000,
        ]);

        $this->assertInstanceOf(Persetujuan::class, $struk->fresh()->persetujuanAktif);
        $this->assertSame($persetujuan->id, $struk->fresh()->persetujuanAktif->id);
    }

    public function test_restrict_on_delete_foreign_key_constraints(): void
    {
        $owner = Akun::where('username', 'owner@service.test')->first();
        $jabatanOwner = Jabatan::find(5);

        // Attempting to delete Jabatan that has an associated Akun must throw QueryException
        $this->expectException(QueryException::class);
        $jabatanOwner->delete();
    }

    public function test_cannot_delete_sparepart_with_mutasi(): void
    {
        $sparepart = Sparepart::where('nama_sparepart', 'LCD Samsung A20')->first();
        $this->assertGreaterThan(0, $sparepart->mutasiStok()->count());

        // Attempting to delete Sparepart that has mutasi_stok must throw QueryException
        $this->expectException(QueryException::class);
        $sparepart->delete();
    }
}
