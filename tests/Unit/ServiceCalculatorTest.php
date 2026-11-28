<?php

namespace Tests\Unit;

use App\Models\Akun;
use App\Models\HasilKeuangan;
use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\Pengaturan;
use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\PenyesuaianTagihan;
use App\Models\Persetujuan;
use App\Models\Sparepart;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use App\Services\ServiceCalculator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected ServiceCalculator $calculator;
    protected Akun $admin;
    protected Akun $teknisi;
    protected Akun $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->calculator = new ServiceCalculator();
        $this->admin = Akun::where('username', 'owner@service.test')->firstOrFail();
        $this->teknisi = Akun::where('username', 'senior@service.test')->firstOrFail();
        $this->pelanggan = Akun::where('username', 'pelanggan@service.test')->firstOrFail();
    }

    /**
     * Test A: Ringan, sparepart 200.000
     * jasa 82.000; tagihan 282.000; teknisi 57.400; toko_jasa 24.600.
     */
    public function test_a_service_ringan_sparepart_200k(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-A',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Test',
            'keluhan' => 'Ganti sparepart',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'ringan',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 35000,
            'persentase_jasa' => 20,
            'jasa_bagian_teknisi' => 70,
        ]);

        $persetujuan = Persetujuan::create([
            'id_struk' => $struk->id,
            'keputusan' => 'setuju',
            'status_pengajuan' => 'aktif',
            'versi' => 1,
            'cara' => 'otomatis',
            'estimasi_tanpa_ku' => 282000,
            'estimasi_dengan_ku' => 282000,
        ]);

        $sparepart = Sparepart::create([
            'nama_sparepart' => 'Part Test 200k',
            'harga_beli' => 150000,
            'harga_jual' => 200000,
            'stok' => 10,
        ]);

        SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $sparepart->id,
            'jumlah' => 1,
            'harga_beli' => 150000,
            'harga_jual' => 200000,
            'id_persetujuan' => $persetujuan->id,
            'waktu_dikeluarkan' => now(),
        ]);

        $result = $this->calculator->calculateCompletion($struk);

        $this->assertEquals(200000, $result['total_sparepart']);
        $this->assertEquals(47000,  $result['nominal_jasa']);      // round(235000 × 20%)
        $this->assertEquals(282000, $result['total_yang_harus_dibayar']); // 235000 + 47000
        $this->assertEquals(282000, $result['total_tagihan']);     // alias
        $this->assertEquals(37600,  $result['teknisi_awal']);      // floor(47000 × 80%)
        $this->assertEquals(9400,   $result['toko_jasa']);         // 47000 - 37600
        $this->assertEquals(37600,  $result['teknisi_akhir']);     // tidak ada KR/KB sparepart
    }

    /**
     * Test B: Seperti A, ada KR lalu KB
     * teknisi 57.400 → 43.050 → 21.525.
     * Tagihan tetap 282.000.
     */
    public function test_b_service_ringan_dengan_kr_dan_kb(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-B',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Test B',
            'keluhan' => 'Ganti sparepart',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'ringan',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 35000,
            'persentase_jasa' => 20,
            'jasa_bagian_teknisi' => 70,
        ]);

        $persetujuan = Persetujuan::create([
            'id_struk' => $struk->id,
            'keputusan' => 'setuju',
            'status_pengajuan' => 'aktif',
            'versi' => 1,
            'cara' => 'otomatis',
            'estimasi_tanpa_ku' => 282000,
            'estimasi_dengan_ku' => 282000,
        ]);

        $sp = Sparepart::create([
            'nama_sparepart' => 'Part Test B',
            'harga_beli' => 150000,
            'harga_jual' => 200000,
            'stok' => 10,
        ]);

        SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $sp->id,
            'jumlah' => 1,
            'harga_beli' => 150000,
            'harga_jual' => 200000,
            'id_persetujuan' => $persetujuan->id,
            'waktu_dikeluarkan' => now(),
        ]);

        $katKR = KategoriKerusakan::where('kode', 'KR')->firstOrFail();
        $katKB = KategoriKerusakan::where('kode', 'KB')->firstOrFail();

        KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $struk->id_teknisi,
            'deskripsi' => 'Laporan Kelalaian Ringan',
            'id_kategori_kerusakan' => $katKR->id,
            'persen_potongan' => 25,
            'id_admin_penentu' => $struk->id_admin,
            'waktu_ditentukan' => now(),
        ]);

        KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $struk->id_teknisi,
            'deskripsi' => 'Laporan Kelalaian Berat',
            'id_kategori_kerusakan' => $katKB->id,
            'persen_potongan' => 50,
            'id_admin_penentu' => $struk->id_admin,
            'waktu_ditentukan' => now(),
        ]);

        $result = $this->calculator->calculateCompletion($struk);

        $this->assertEquals(282000, $result['total_tagihan']);
        // v2: KR/KB tanpa sparepart = kerugian 0, teknisi tidak dipotong secara sequential
        $this->assertEquals(37600, $result['teknisi_awal']);   // floor(47000 × 80%)
        $this->assertEquals(37600, $result['teknisi_akhir']);  // tidak ada sparepart di KR/KB
        $this->assertEquals(0,     $result['potongan_teknisi']); // tidak ada modal yang hilang
    }

    /**
     * Test C: Kasus Bu Fida
     * Berat, sedang (Tarif 60.000, Persentase 35%), tanpa DP.
     * Diagnosa baterai 260.000 (beli = jual).
     * KU LCD 320.000 (beli = jual).
     * KR kamera 100.000 (beli = 100.000).
     */
    public function test_c_kasus_bu_fida(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-C',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Bu Fida',
            'keluhan' => 'Mati total',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 60000,
            'persentase_jasa' => 35,
            'jasa_bagian_teknisi' => 70,
            'wajib_dp' => false,
            'nominal_dp_diminta' => 0,
        ]);

        $persetujuan = Persetujuan::create([
            'id_struk' => $struk->id,
            'keputusan' => 'setuju',
            'status_pengajuan' => 'aktif',
            'versi' => 1,
            'cara' => 'pelanggan',
            'estimasi_tanpa_ku' => 432000,
            'estimasi_dengan_ku' => 864000,
        ]);

        // 1. Diagnosa Baterai 260.000
        $spBaterai = Sparepart::create([
            'nama_sparepart' => 'Baterai Test C',
            'harga_beli' => 260000,
            'harga_jual' => 260000,
            'stok' => 5,
        ]);

        SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $spBaterai->id,
            'jumlah' => 1,
            'harga_beli' => 260000,
            'harga_jual' => 260000,
            'id_persetujuan' => $persetujuan->id,
            'waktu_dikeluarkan' => now(),
        ]);

        // 2. Laporan KU LCD 320.000
        $spLcd = Sparepart::create([
            'nama_sparepart' => 'LCD Test C',
            'harga_beli' => 320000,
            'harga_jual' => 320000,
            'stok' => 5,
        ]);

        $katKU = KategoriKerusakan::where('kode', 'KU')->firstOrFail();

        $lapKU = KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $struk->id_teknisi,
            'deskripsi' => 'Kerusakan LCD akibat risiko unit',
            'id_kategori_kerusakan' => $katKU->id,
            'persen_potongan' => 0,
            'id_admin_penentu' => $struk->id_admin,
            'waktu_ditentukan' => now(),
        ]);

        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $lapKU->id,
            'id_sparepart' => $spLcd->id,
            'jumlah' => 1,
            'harga_beli' => 320000,
            'harga_jual' => 320000,
            'waktu_dikeluarkan' => now(),
        ]);

        // 3. Laporan KR Kamera 100.000
        $spKamera = Sparepart::create([
            'nama_sparepart' => 'Kamera Test C',
            'harga_beli' => 100000,
            'harga_jual' => 100000,
            'stok' => 5,
        ]);

        $katKR = KategoriKerusakan::where('kode', 'KR')->firstOrFail();

        $lapKR = KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $struk->id_teknisi,
            'deskripsi' => 'Kamera terkena solder',
            'id_kategori_kerusakan' => $katKR->id,
            'persen_potongan' => 25,
            'id_admin_penentu' => $struk->id_admin,
            'waktu_ditentukan' => now(),
        ]);

        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $lapKR->id,
            'id_sparepart' => $spKamera->id,
            'jumlah' => 1,
            'harga_beli' => 100000,
            'harga_jual' => 100000,
            'waktu_dikeluarkan' => now(),
        ]);

        $result = $this->calculator->calculateCompletion($struk);

        // v2 Algorithm values:
        // basis = 260000 (spDiag) + 60000 (tarif) + 320000 (KU jual) = 640000
        // jasa = round(640000 × 35%) = 224000
        // total = 864000
        // bagian_teknisi = floor(224000 × 80%) = 179200
        // bagian_layanan = 224000 - 179200 = 44800
        // KR: modal 100000 × 25% = 25000 kerugian teknisi, 100000 × 75% = 75000 kerugian layanan
        // pendapatan_teknisi = max(0, 179200 - 25000) = 154200
        // pendapatan_layanan = 44800 + 260000 + 60000 + 320000 - 75000 = 609800
        $this->assertEquals(640000,  $result['basis']);
        $this->assertEquals(320000,  $result['tagihan_sparepart_ku']); // KU tagihan = harga_jual
        $this->assertEquals(260000,  $result['tagihan_sparepart']);
        $this->assertEquals(580000,  $result['total_sparepart']);   // 260000 + 320000
        $this->assertEquals(224000,  $result['nominal_jasa']);      // round(640000 × 35%)
        $this->assertEquals(864000,  $result['total_yang_harus_dibayar']); // basis + jasa
        $this->assertEquals(864000,  $result['total_tagihan']);     // alias
        $this->assertEquals(179200,  $result['teknisi_awal']);      // floor(224000 × 80%)
        $this->assertEquals(44800,   $result['toko_jasa']);         // 224000 - 179200
        $this->assertEquals(154200,  $result['teknisi_akhir']);     // 179200 - 25000
        $this->assertEquals(25000,   $result['potongan_teknisi']);  // 25% × modal 100000
        $this->assertEquals(25000,   $result['kerugian_teknisi']);  // 25% × 100000 modal KR
        $this->assertEquals(75000,   $result['kerugian_layanan']);  // 75% × 100000 modal KR
        $this->assertEquals(609800,  $result['pendapatan_layanan']); // 44800+260000+60000+320000-75000
    }

    /**
     * Test D: Batal, DP 100.000
     */
    public function test_d_batal_dp_100k(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-D',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Test D',
            'keluhan' => 'Batal',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'wajib_dp' => true,
            'nominal_dp_diminta' => 100000,
            'persen_biaya_diagnosa' => 3,
            'diagnosa_bagian_teknisi' => 70,
        ]);

        $struk->pembayaran()->create([
            'jenis' => 'dp',
            'jumlah' => 100000,
            'metode' => 'transfer',
            'id_admin' => $struk->id_admin,
        ]);

        $result = $this->calculator->calculateCancellation($struk);

        $this->assertEquals(3000, $result['biaya_diagnosa']);
        $this->assertEquals(97000, $result['pengembalian']);
        $this->assertEquals(2100, $result['bagian_teknisi']);
        $this->assertEquals(900, $result['bagian_toko']);
    }

    /**
     * Test E: Batal tanpa DP: semua 0.
     */
    public function test_e_batal_tanpa_dp(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-E',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Test E',
            'keluhan' => 'Batal',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'wajib_dp' => false,
            'nominal_dp_diminta' => 0,
            'persen_biaya_diagnosa' => 3,
            'diagnosa_bagian_teknisi' => 70,
        ]);

        $result = $this->calculator->calculateCancellation($struk);

        $this->assertEquals(0, $result['biaya_diagnosa']);
        $this->assertEquals(0, $result['pengembalian']);
        $this->assertEquals(0, $result['bagian_teknisi']);
        $this->assertEquals(0, $result['bagian_toko']);
    }

    /**
     * Test I: Penutupan Manual
     */
    public function test_i_penutupan_manual(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-I',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Test I',
            'keluhan' => 'Manual',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'wajib_dp' => true,
            'nominal_dp_diminta' => 100000,
        ]);

        $struk->pembayaran()->create([
            'jenis' => 'dp',
            'jumlah' => 100000,
            'metode' => 'transfer',
            'id_admin' => $struk->id_admin,
        ]);

        $nominal = 150000;
        $bagianTeknisi = 100000;
        $bagianToko = 50000;
        $modalHilang = 80000;

        $result = $this->calculator->calculateManualClosure(
            $struk,
            $nominal,
            $bagianTeknisi,
            $bagianToko,
            $modalHilang
        );

        $this->assertEquals(50000, $result['selisih']);
        $this->assertEquals(-30000, $result['hasil_toko']);
    }

    /**
     * Test P: Penyesuaian Tagihan (Diskon)
     */
    public function test_p_penyesuaian_tagihan(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-P',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Test P',
            'keluhan' => 'Diskon',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tarif' => 60000,
            'persentase_jasa' => 35,
            'jasa_bagian_teknisi' => 70,
        ]);

        $persetujuan = Persetujuan::create([
            'id_struk' => $struk->id,
            'keputusan' => 'setuju',
            'status_pengajuan' => 'aktif',
            'versi' => 1,
            'cara' => 'pelanggan',
            'estimasi_tanpa_ku' => 432000,
            'estimasi_dengan_ku' => 864000,
        ]);

        $spBaterai = Sparepart::create(['nama_sparepart' => 'Bat P', 'harga_beli' => 260000, 'harga_jual' => 260000, 'stok' => 5]);
        SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $spBaterai->id,
            'jumlah' => 1,
            'harga_beli' => 260000,
            'harga_jual' => 260000,
            'id_persetujuan' => $persetujuan->id,
            'waktu_dikeluarkan' => now(),
        ]);

        $spLcd = Sparepart::create(['nama_sparepart' => 'LCD P', 'harga_beli' => 320000, 'harga_jual' => 320000, 'stok' => 5]);
        $katKU = KategoriKerusakan::where('kode', 'KU')->firstOrFail();
        $lapKU = KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id, 'id_teknisi' => $struk->id_teknisi, 'deskripsi' => 'KU', 'id_kategori_kerusakan' => $katKU->id,
            'persen_potongan' => 0, 'id_admin_penentu' => $struk->id_admin, 'waktu_ditentukan' => now(),
        ]);
        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $lapKU->id, 'id_sparepart' => $spLcd->id, 'jumlah' => 1,
            'harga_beli' => 320000, 'harga_jual' => 320000, 'waktu_dikeluarkan' => now(),
        ]);

        $spKamera = Sparepart::create(['nama_sparepart' => 'Kam P', 'harga_beli' => 100000, 'harga_jual' => 100000, 'stok' => 5]);
        $katKR = KategoriKerusakan::where('kode', 'KR')->firstOrFail();
        $lapKR = KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id, 'id_teknisi' => $struk->id_teknisi, 'deskripsi' => 'KR', 'id_kategori_kerusakan' => $katKR->id,
            'persen_potongan' => 25, 'id_admin_penentu' => $struk->id_admin, 'waktu_ditentukan' => now(),
        ]);
        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $lapKR->id, 'id_sparepart' => $spKamera->id, 'jumlah' => 1,
            'harga_beli' => 100000, 'harga_jual' => 100000, 'waktu_dikeluarkan' => now(),
        ]);

        // Tambahkan potongan 50.000
        PenyesuaianTagihan::create([
            'id_struk' => $struk->id,
            'nominal' => 50000,
            'alasan' => 'Diskon kompensasi keterlambatan',
            'id_admin' => $struk->id_admin,
            'waktu' => now(),
        ]);

        $result = $this->calculator->calculateCompletion($struk);

        // v2 Algorithm values (same scenario as Test C + potongan 50.000):
        // basis = 640000, jasa = 224000, total = 864000, tagihan_akhir = 814000
        // pendapatan_layanan = 609800, hasil_toko = 609800 - 50000 = 559800
        $this->assertEquals(814000,  $result['tagihan_akhir']);   // 864000 - 50000
        $this->assertEquals(154200,  $result['teknisi_akhir']);   // 179200 - 25000
        $this->assertEquals(50000,   $result['potongan_tagihan']); // diskon
    }
}
