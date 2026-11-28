<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\HasilKeuangan;
use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\Pengaturan;
use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\PenugasanTeknisi;
use App\Models\PenyesuaianTagihan;
use App\Models\Persetujuan;
use App\Models\Sparepart;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap7KeuanganPelunasanPenutupanTest extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisiJunior;
    protected Akun $teknisiSenior;
    protected Akun $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = Akun::where('username', 'owner@service.test')->firstOrFail();
        $this->teknisiJunior = Akun::where('username', 'junior@service.test')->firstOrFail();
        $this->teknisiSenior = Akun::where('username', 'senior@service.test')->firstOrFail();
        $this->pelanggan = Akun::where('username', 'pelanggan@service.test')->firstOrFail();
    }

    /**
     * Test Penutupan Selesai & Garansi Aktif (Bagian 5, 9, 10, 13).
     */
    public function test_penutupan_selesai_dan_garansi_aktif(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-SELESAI',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'id_admin' => $this->admin->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung A20',
            'keluhan' => 'Ganti LCD',
            'kondisi_fisik' => 'Layar retak',
            'jenis_service' => 'ringan',
            'tahapan' => 'penyerahan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 35000,
            'persentase_jasa' => 20,
            'jasa_bagian_teknisi' => 70,
            'lama_garansi_hari' => 30,
            'keterangan_garansi' => 'Garansi toko 30 hari',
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

        $sp = Sparepart::where('nama_sparepart', 'like', '%LCD%')->firstOrFail();
        SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $sp->id,
            'jumlah' => 1,
            'harga_beli' => 150000,
            'harga_jual' => 200000,
            'id_persetujuan' => $persetujuan->id,
            'waktu_dikeluarkan' => now(),
        ]);

        // Belum lunas: tutup selesai harus ditolak
        $response = $this->actingAs($this->admin)->post(route('struk.tutup_selesai', $struk));
        $response->assertSessionHasErrors(['error']);
        $this->assertDatabaseMissing('hasil_keuangan', ['id_struk' => $struk->id]);

        // Catat pelunasan sebesar tagihan (Rp282.000)
        $this->actingAs($this->admin)->post(route('struk.pelunasan.bayar', $struk), [
            'jumlah' => 282000,
            'metode' => 'tunai',
            'catatan' => 'Lunas',
        ])->assertSessionHas('success');

        // Sekarang tutup selesai
        $this->actingAs($this->admin)->post(route('struk.tutup_selesai', $struk))
            ->assertRedirect(route('struk.show', $struk))
            ->assertSessionHas('success');

        $struk->refresh();
        $this->assertEquals('selesai', $struk->tahapan);
        $this->assertEquals('selesai', $struk->status_pengerjaan);
        $this->assertNotNull($struk->tanggal_selesai);
        $this->assertNotNull($struk->tanggal_penyerahan);
        $this->assertNotNull($struk->tanggal_garansi_berakhir);

        $this->assertDatabaseHas('hasil_keuangan', [
            'id_struk'                     => $struk->id,
            'jenis_penutupan'              => 'selesai',
            // v2: basis = 200000(sp) + 35000(tarif) = 235000; jasa = round(235000×20%) = 47000; total = 282000
            // bagian_teknisi = floor(47000×80%) = 37600; bagian_layanan = 9400
            'total_tagihan'                => 282000,
            'pendapatan_jasa'              => 47000,
            'teknisi_awal'                 => 37600,
            'teknisi_akhir'                => 37600,
            'toko_dari_jasa_atau_diagnosa' => 9400,
        ]);
    }

    /**
     * Test O: Ganti Teknisi & Pembagian Jatah Multi Teknisi
     * teknisi_awal 198.800 dibagi A 98.800 dan B 100.000, dengan satu KR tanggung jawab B:
     * potongan 25.000, A 98.800, B 75.000.
     */
    public function test_o_ganti_teknisi_dan_pembagian_jatah(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-MULTI-TEKNISI',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'id_admin' => $this->admin->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Multi',
            'keluhan' => 'Kerusakan kompleks',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'penyerahan',
            'status_pengerjaan' => 'diproses',
            'tarif' => 60000,
            'persentase_jasa' => 35,
            'jasa_bagian_teknisi' => 70,
        ]);

        // Catat riwayat penugasan untuk teknisi Junior (A) dan Senior (B)
        PenugasanTeknisi::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'mulai' => now()->subDays(3),
            'selesai' => now()->subDays(1),
            'alasan' => 'Teknisi awal diagnosa',
            'id_admin' => $this->admin->id,
        ]);

        PenugasanTeknisi::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'mulai' => now()->subDays(1),
            'selesai' => null,
            'alasan' => 'Teknisi pengganti',
            'id_admin' => $this->admin->id,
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

        $spBaterai = Sparepart::create(['nama_sparepart' => 'Bat Multi', 'harga_beli' => 260000, 'harga_jual' => 260000, 'stok' => 5]);
        SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $spBaterai->id,
            'jumlah' => 1,
            'harga_beli' => 260000,
            'harga_jual' => 260000,
            'id_persetujuan' => $persetujuan->id,
            'waktu_dikeluarkan' => now(),
        ]);

        $spLcd = Sparepart::create(['nama_sparepart' => 'LCD Multi', 'harga_beli' => 320000, 'harga_jual' => 320000, 'stok' => 5]);
        $katKU = KategoriKerusakan::where('kode', 'KU')->firstOrFail();
        $lapKU = KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id, 'id_teknisi' => $this->teknisiJunior->id, 'deskripsi' => 'KU', 'id_kategori_kerusakan' => $katKU->id,
            'persen_potongan' => 0, 'id_admin_penentu' => $this->admin->id, 'waktu_ditentukan' => now(),
        ]);
        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $lapKU->id, 'id_sparepart' => $spLcd->id, 'jumlah' => 1,
            'harga_beli' => 320000, 'harga_jual' => 320000, 'waktu_dikeluarkan' => now(),
        ]);

        // KR kamera yang menjadi tanggung jawab Teknisi Senior (B)
        $spKamera = Sparepart::create(['nama_sparepart' => 'Kam Multi', 'harga_beli' => 100000, 'harga_jual' => 100000, 'stok' => 5]);
        $katKR = KategoriKerusakan::where('kode', 'KR')->firstOrFail();
        $lapKR = KerusakanDiluarDiagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'id_teknisi_penanggung' => $this->teknisiSenior->id, // Penanggung Senior!
            'deskripsi' => 'KR B',
            'id_kategori_kerusakan' => $katKR->id,
            'persen_potongan' => 25,
            'id_admin_penentu' => $this->admin->id,
            'waktu_ditentukan' => now(),
        ]);
        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $lapKR->id, 'id_sparepart' => $spKamera->id, 'jumlah' => 1,
            'harga_beli' => 100000, 'harga_jual' => 100000, 'waktu_dikeluarkan' => now(),
        ]);

        $struk->refresh();
        $calcAwal = app(\App\Services\ServiceCalculator::class)->calculateCompletion($struk);

        // Pelunasan tagihan
        $this->actingAs($this->admin)->post(route('struk.pelunasan.bayar', $struk), [
            'jumlah' => $calcAwal['tagihan_akhir'],
            'metode' => 'transfer',
        ])->assertSessionHas('success');

        // Percobaan 1: Pembagian salah total (jumlah != 179.200 teknisi_awal v2) -> DITOLAK
        $responseSalah = $this->actingAs($this->admin)->post(route('struk.tutup_selesai', $struk), [
            'pembagian_teknisi' => [
                $this->teknisiJunior->id => 100000,
                $this->teknisiSenior->id => 50000,
            ],
        ]);
        $responseSalah->assertSessionHasErrors(['error']);

        // v2: teknisi_awal = floor(224000 × 80%) = 179200
        // Pembagian benar: Junior 89600, Senior 89600 (total = 179200)
        // Penanggung KR adalah Senior: potongan = round(100000 × 25%) = 25000
        // Senior jatah akhir = 89600 - 25000 = 64600; Junior tetap 89600
        $responseBenar = $this->actingAs($this->admin)->post(route('struk.tutup_selesai', $struk), [
            'pembagian_teknisi' => [
                $this->teknisiJunior->id => 89600,
                $this->teknisiSenior->id => 89600,
            ],
        ]);
        $responseBenar->assertSessionHas('success');

        $this->assertDatabaseHas('pembagian_teknisi', [
            'id_struk'   => $struk->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'jatah_awal' => 89600,
            'potongan'   => 0,
            'jatah_akhir'=> 89600,
        ]);

        $this->assertDatabaseHas('pembagian_teknisi', [
            'id_struk'   => $struk->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'jatah_awal' => 89600,
            // KR kerugian diambil dari nominal modal sparepart × persentase (25000), bukan dari jatah
            'potongan'   => 25000,
            'jatah_akhir'=> 64600,
        ]);
    }

    /**
     * Test J: Koreksi Keuangan pada Struk yang Sudah Ditutup
     * Data asli tidak diubah; hanya admin; catatan baru di koreksi_keuangan.
     */
    public function test_j_koreksi_keuangan_hanya_admin(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-KOREKSI',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'id_admin' => $this->admin->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Koreksi',
            'keluhan' => 'Koreksi test',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'ringan',
            'tahapan' => 'selesai',
            'status_pengerjaan' => 'selesai',
        ]);

        HasilKeuangan::create([
            'id_struk' => $struk->id,
            'jenis_penutupan' => 'selesai',
            'tanggal_tutup' => now(),
            'total_tagihan' => 200000,
            'pendapatan_jasa' => 50000,
            'teknisi_awal' => 35000,
            'teknisi_akhir' => 35000,
            'toko_dari_jasa_atau_diagnosa' => 15000,
            'hasil_toko' => 15000,
        ]);

        // Teknisi mencoba koreksi -> 403 Forbidden
        $this->actingAs($this->teknisiSenior)->post(route('struk.koreksi_keuangan', $struk), [
            'selisih_total_tagihan' => 10000,
            'selisih_teknisi' => 7000,
            'selisih_toko' => 3000,
            'alasan' => 'Salah input biaya',
        ])->assertForbidden();

        // Admin melakukan koreksi -> Berhasil
        $this->actingAs($this->admin)->post(route('struk.koreksi_keuangan', $struk), [
            'selisih_total_tagihan' => 10000,
            'selisih_teknisi' => 7000,
            'selisih_toko' => 3000,
            'alasan' => 'Penyesuaian kekurangan hitung admin',
        ])->assertSessionHas('success');

        // Data hasil_keuangan asli TIDAK BERUBAH
        $this->assertDatabaseHas('hasil_keuangan', [
            'id_struk' => $struk->id,
            'total_tagihan' => 200000,
        ]);

        // Data tercatat di koreksi_keuangan
        $this->assertDatabaseHas('koreksi_keuangan', [
            'id_struk' => $struk->id,
            'selisih_total_tagihan' => 10000,
            'selisih_teknisi' => 7000,
            'selisih_toko' => 3000,
            'alasan' => 'Penyesuaian kekurangan hitung admin',
        ]);
    }

    /**
     * Test I: Penutupan Manual lewat Controller
     */
    public function test_penutupan_manual_berhasil(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-MANUAL',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'id_admin' => $this->admin->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung Manual',
            'keluhan' => 'Batal tengah jalan',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'berat',
            'tahapan' => 'perbaikan',
            'status_pengerjaan' => 'diproses',
            'wajib_dp' => true,
            'nominal_dp_diminta' => 100000,
        ]);

        $struk->pembayaran()->create([
            'jenis' => 'dp',
            'jumlah' => 100000,
            'metode' => 'transfer',
            'id_admin' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('struk.tutup_manual.post', $struk), [
            'target_tahapan' => 'dibatalkan',
            'nominal' => 150000,
            'bagian_teknisi' => 100000,
            'bagian_toko' => 50000,
            'alasan' => 'Pelanggan membatalkan perbaikan di tengah jalan',
        ]);

        $response->assertRedirect(route('struk.show', $struk));
        $response->assertSessionHas('success');

        $struk->refresh();
        $this->assertEquals('dibatalkan', $struk->tahapan);
        $this->assertEquals('selesai', $struk->status_pengerjaan);

        // Pelunasan otomatis tercatat untuk selisih 50.000
        $this->assertDatabaseHas('pembayaran', [
            'id_struk' => $struk->id,
            'jenis' => 'pelunasan',
            'jumlah' => 50000,
        ]);
    }
}
