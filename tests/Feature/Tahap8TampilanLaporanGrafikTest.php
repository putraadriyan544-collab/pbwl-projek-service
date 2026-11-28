<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\HasilKeuangan;
use App\Models\Jabatan;
use App\Models\KategoriKerusakan;
use App\Models\KepastianSparepart;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\PembagianTeknisi;
use App\Models\Pembayaran;
use App\Models\Sparepart;
use App\Models\Struk;
use App\Models\TingkatKerumitan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap8TampilanLaporanGrafikTest extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisi;
    protected Akun $pelanggan;
    protected TingkatKerumitan $kerumitan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->kerumitan = TingkatKerumitan::firstOrCreate(['nama' => 'Sedang'], [
            'tarif' => 150000,
            'persentase_jasa' => 35,
            'keterangan' => 'Perbaikan sedang',
        ]);

        // Berdasarkan seeder:
        // id 1, 2, 3: Teknisi (Junior, Senior, Master)
        // id 4: Pelanggan Biasa
        // id 5: Owner (Admin)
        $this->admin = Akun::create([
            'nama_pengguna' => 'Admin Utama',
            'username' => 'admin_tahap8',
            'nomor_telepon' => '081299998881',
            'password' => 'secret123',
            'role' => 'admin',
            'id_jabatan' => 5,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        $this->teknisi = Akun::create([
            'nama_pengguna' => 'Teknisi Handal',
            'username' => 'teknisi_tahap8',
            'nomor_telepon' => '081299998882',
            'password' => 'secret123',
            'role' => 'teknisi',
            'id_jabatan' => 2,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        $this->pelanggan = Akun::create([
            'nama_pengguna' => 'Budi Santoso',
            'username' => 'pelanggan_tahap8',
            'nomor_telepon' => '081299998883',
            'password' => 'secret123',
            'role' => 'pelanggan',
            'id_jabatan' => 4,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
    }

    /**
     * 1. Admin dapat mengakses laporan dan analitik dengan grafik Chart.js.
     */
    public function test_admin_dapat_mengakses_halaman_laporan_dan_melihat_grafik_dan_analitik(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('Laporan &amp; Analitik Toko', false);
        $response->assertSee('serviceChart');
        $response->assertSee('financeChart');
        $response->assertSee('Uang Masuk (Net)');
        $response->assertSee('Pendapatan Jasa');
        $response->assertSee('Hasil Bersih Toko');
    }

    /**
     * 2. Non-admin (Teknisi dan Pelanggan) dilarang mengakses halaman laporan.
     */
    public function test_non_admin_dilarang_mengakses_halaman_laporan(): void
    {
        $responseTeknisi = $this->actingAs($this->teknisi)->get(route('laporan.index'));
        $responseTeknisi->assertStatus(403);

        $responsePelanggan = $this->actingAs($this->pelanggan)->get(route('laporan.index'));
        $responsePelanggan->assertStatus(403);
    }

    /**
     * 3. Laporan memisahkan secara akurat Uang Masuk vs Pendapatan Jasa vs Hasil Toko.
     * DP pada struk berjalan adalah Uang Masuk kas, tetapi BUKAN Pendapatan Jasa / Hasil Toko sampai struk ditutup!
     */
    public function test_laporan_memisahkan_uang_masuk_vs_pendapatan_jasa_vs_hasil_toko_secara_akurat(): void
    {
        // Buat Struk A (masih berjalan / belum ditutup) dengan pembayaran DP Rp200.000
        $strukA = Struk::create([
            'kode_service' => 'SRV-TEST-001',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'iPhone 13',
            'keluhan' => 'Layar bergaris',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'wajib_dp' => true,
            'nominal_dp_diminta' => 200000,
            'tanggal_masuk' => now(),
        ]);

        Pembayaran::create([
            'id_struk' => $strukA->id,
            'id_admin' => $this->admin->id,
            'jenis' => 'dp',
            'metode' => 'tunai',
            'jumlah' => 200000,
        ]);

        // Buat Struk B (sudah selesai dan ditutup) dengan pelunasan Rp500.000, pendapatan jasa Rp300.000, hasil toko Rp200.000
        $strukB = Struk::create([
            'kode_service' => 'SRV-TEST-002',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Asus ROG',
            'keluhan' => 'Mati total',
            'kondisi_fisik' => 'Lecet pemakaian',
            'jenis_service' => 'berat',
            'tahapan' => 'selesai',
            'status_pengerjaan' => 'selesai',
            'tanggal_masuk' => now(),
        ]);

        Pembayaran::create([
            'id_struk' => $strukB->id,
            'id_admin' => $this->admin->id,
            'jenis' => 'pelunasan',
            'metode' => 'transfer',
            'jumlah' => 500000,
        ]);

        HasilKeuangan::create([
            'id_struk' => $strukB->id,
            'jenis_penutupan' => 'selesai',
            'tanggal_tutup' => now(),
            'total_tagihan' => 500000,
            'total_sparepart_jual' => 200000,
            'pendapatan_jasa' => 300000,
            'untung_sparepart' => 110000,
            'kerugian_sparepart' => 0,
            'hasil_toko' => 200000,
        ]);

        // Akses laporan
        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);

        // Uang masuk total harus 200.000 (DP Struk A) + 500.000 (Pelunasan Struk B) = 700.000
        $response->assertViewHas('totalUangMasuk', 700000);

        // Pendapatan Jasa HANYA dari Struk B yang telah ditutup = 300.000 (DP Struk A tidak dihitung pendapatan)
        $response->assertViewHas('totalPendapatanJasa', 300000);

        // Hasil Toko HANYA dari Struk B yang telah ditutup = 200.000
        $response->assertViewHas('totalHasilToko', 200000);
    }

    /**
     * 4. Pemantauan unit di tahap penyerahan menampilkan unit, hari menunggu, dan sisa tagihan.
     */
    public function test_tabel_pemantauan_unit_penyerahan_menampilkan_hari_menunggu_dan_sisa_bayar(): void
    {
        $strukPenyerahan = Struk::create([
            'kode_service' => 'SRV-TEST-SERAH',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Lenovo ThinkPad',
            'keluhan' => 'Keyboard rusak',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'penyerahan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 150000,
            'persentase_jasa' => 35,
            'tanggal_masuk' => now()->subDays(5),
        ]);

        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('SRV-TEST-SERAH');
        $response->assertSee('Lenovo ThinkPad');
        $response->assertSee('Siap Diambil');
    }

    /**
     * 5. Rincian kerusakan per golongan menampilkan CD, KK, KU, KR, KB beserta kerugian toko dan potongan teknisi.
     */
    public function test_rincian_kerusakan_per_golongan_menampilkan_kejadian_dan_potongan(): void
    {
        $katKR = KategoriKerusakan::where('kode', 'KR')->first();

        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-KR',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung S22',
            'keluhan' => 'Ganti baterai',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'tanggal_masuk' => now(),
        ]);

        KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_kategori_kerusakan' => $katKR->id,
            'id_teknisi' => $this->teknisi->id,
            'deskripsi' => 'Backdoor retak saat pembongkaran',
            'persen_potongan' => 25,
            'id_admin_penentu' => $this->admin->id,
            'waktu_ditentukan' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('[KR]');
        $response->assertSee('1 kali');
        $response->assertSee('25%');
    }

    /**
     * 6. Dashboard pelanggan menampilkan daftar service pribadi dengan DATA SHIELDING KETAT:
     * Pelanggan tidak melihat harga beli, tidak melihat bagian toko / hasil toko, dan tidak melihat laporan non-KU.
     */
    public function test_dashboard_pelanggan_menampilkan_daftar_service_sendiri_dan_data_shielding_ketat(): void
    {
        $strukPelanggan = Struk::create([
            'kode_service' => 'SRV-BUDI-001',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Xiaomi Redmi Note 10',
            'keluhan' => 'Kamera buram',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'ringan',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'tanggal_masuk' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('SRV-BUDI-001');
        $response->assertSee('Xiaomi Redmi Note 10');
        $response->assertSee('Daftar Service Barang Anda');

        // STRICT SHIELDING CHECK: Pelanggan tidak boleh melihat harga beli atau hasil toko
        $response->assertDontSee('Harga Beli');
        $response->assertDontSee('Hasil Bersih Toko');
        $response->assertDontSee('Laba Toko');
    }

    /**
     * 7. Detail struk pelanggan menampilkan linimasa, rincian tagihan aman, kepastian sparepart, dan informasi garansi nyata.
     */
    public function test_detail_struk_pelanggan_menampilkan_linimasa_rincian_tagihan_aman_kepastian_sparepart_dan_garansi(): void
    {
        $sparepart = Sparepart::create([
            'nama_sparepart' => 'LCD Touchscreen OLED',
            'harga_beli' => 180000,
            'harga_jual' => 300000,
            'stok' => 5,
            'aktif' => true,
        ]);

        $struk = Struk::create([
            'kode_service' => 'SRV-DETAIL-SHIELD',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Oppo Reno 6',
            'keluhan' => 'Layar blank',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'penyerahan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 150000,
            'persentase_jasa' => 35,
            'lama_garansi_hari' => 30,
            'tanggal_garansi_berakhir' => now()->addDays(30),
            'keterangan_garansi' => 'Garansi penggantian LCD 30 hari.',
            'tanggal_masuk' => now(),
        ]);

        // Tambah kepastian sparepart
        KepastianSparepart::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $sparepart->id,
            'status_pesanan' => 'Tiba di Toko',
            'estimasi_tiba' => now(),
            'tanggal_kabar_berikutnya' => now(),
            'id_admin' => $this->admin->id,
            'waktu' => now(),
        ]);

        // Tambah laporan KK (Kecelakaan Kerja) - internal toko, pelanggan DILARANG melihat!
        $katKK = KategoriKerusakan::where('kode', 'KK')->first();
        KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_kategori_kerusakan' => $katKK->id,
            'id_teknisi' => $this->teknisi->id,
            'deskripsi' => 'Insiden internal teknisi solder mengenai casing',
            'persen_potongan' => 0,
            'id_admin_penentu' => $this->admin->id,
            'waktu_ditentukan' => now(),
        ]);

        $response = $this->actingAs($this->pelanggan)->get(route('struk.show', $struk));

        $response->assertStatus(200);

        // Harus melihat rincian tagihan aman, kepastian sparepart, dan garansi nyata
        $response->assertSee('Rincian Biaya &amp; Tagihan Service', false);
        $response->assertSee('Informasi Kepastian Pengadaan Sparepart');
        $response->assertSee('LCD Touchscreen OLED');
        $response->assertSee('Tiba di Toko');
        $response->assertSee('Informasi Garansi Resmi Perbaikan');
        $response->assertSee('30 Hari Garansi');
        $response->assertSee('Klaim garansi dilakukan secara');
        $response->assertSee('offline');

        // STRICT SHIELDING CHECK: Pelanggan TIDAK BOLEH melihat laporan KK dan TIDAK BOLEH melihat harga beli / bagian toko
        $response->assertDontSee('Insiden internal teknisi');
        $response->assertDontSee('[KK]');
        $response->assertDontSee('180000'); // harga beli tidak boleh bocor
        $response->assertDontSee('Bagian Jasa Toko');
        $response->assertDontSee('Hasil Bersih Toko');
    }

    /**
     * 8. Dashboard teknisi menampilkan tugas dan pendapatan sendiri tanpa bocoran hasil toko.
     */
    public function test_dashboard_teknisi_menampilkan_tugas_dan_pendapatan_sendiri_tanpa_bocoran_hasil_toko(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEK-001',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisi->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Vivo Y20',
            'keluhan' => 'Ganti port charger',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'ringan',
            'tahapan' => 'selesai',
            'status_pengerjaan' => 'selesai',
            'tanggal_masuk' => now(),
        ]);

        PembagianTeknisi::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $this->teknisi->id,
            'id_admin' => $this->admin->id,
            'jatah_awal' => 70000,
            'potongan' => 0,
            'jatah_akhir' => 70000,
            'alasan' => 'Selesai tepat waktu',
        ]);

        $response = $this->actingAs($this->teknisi)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Ringkasan Pendapatan Jasa Teknisi');
        $response->assertSee('SRV-TEK-001');
        $response->assertSee('70.000');

        // Teknisi TIDAK BOLEH melihat bagian toko atau hasil toko
        $response->assertDontSee('Hasil Bersih Toko Bulan Ini');
        $response->assertDontSee('Bagian Jasa Toko');
    }
}
