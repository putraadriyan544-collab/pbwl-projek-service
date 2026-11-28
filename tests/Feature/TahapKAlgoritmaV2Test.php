<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Diagnosa;
use App\Models\HasilKeuangan;
use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\PersentasePembagianJasa;
use App\Models\Persetujuan;
use App\Models\Sparepart;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use App\Services\DamageReportService;
use App\Services\ServiceCalculator;
use App\Services\SettlementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Stage K — Tes algoritma v2 (Dokumen Bisnis Revisi)
 *
 * Mencakup:
 * A. Formula KK: 100% kerugian layanan, teknisi 0%
 * B. Formula KU: harga jual masuk tagihan pelanggan, bukan kerugian
 * C. Snapshot terkunci setelah selesai (dikunci_pada not null)
 * D. delete diblokir pada tahap perbaikan & setelahnya
 * E. riwayat_dp: catatan ekspektasi dp tercatat saat persetujuan disetujui
 * F. Formula basis = sparepart_diagnosa + tarif + tagihan_KU
 * G. Pembagian jasa menggunakan tabel persentase_pembagian_jasa
 */
class TahapKAlgoritmaV2Test extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisiSenior;
    protected Akun $pelanggan;
    protected Sparepart $sparePart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin         = Akun::where('username', 'owner@service.test')->firstOrFail();
        $this->teknisiSenior = Akun::where('username', 'senior@service.test')->firstOrFail();
        $this->pelanggan     = Akun::where('username', 'pelanggan@service.test')->firstOrFail();
        $this->sparePart     = Sparepart::first();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helper: buat struk di tahap penyerahan siap untuk tutupSelesai
    // ─────────────────────────────────────────────────────────────────────────
    private function buatStrukSiapSelesai(array $override = []): Struk
    {
        return Struk::create(array_merge([
            'kode_service'     => 'SRV-KV2-' . uniqid(),
            'id_pelanggan'     => $this->pelanggan->id,
            'id_teknisi'       => $this->teknisiSenior->id,
            'id_admin'         => $this->admin->id,
            'kategori_barang'  => 'hp',
            'merek_tipe'       => 'Test Device',
            'keluhan'          => 'Test',
            'kondisi_fisik'    => 'Normal',
            'jenis_service'    => 'berat',
            'tahapan'          => 'penyerahan',
            'status_pengerjaan'=> 'diproses',
            'tarif'            => 20000,
            'persentase_jasa'  => 20,
            'jasa_bagian_teknisi' => 80,
            'lama_garansi_hari' => 7,
        ], $override));
    }

    private function buatPersetujuanSetuju(Struk $struk): Persetujuan
    {
        return Persetujuan::create([
            'id_struk'          => $struk->id,
            'keputusan'         => 'setuju',
            'status_pengajuan'  => 'aktif',
            'versi'             => 1,
            'cara'              => 'otomatis',
            'estimasi_tanpa_ku' => 0,
            'estimasi_dengan_ku'=> 0,
        ]);
    }

    private function buatSparepartDiagnosa(Struk $struk, int $hargaJual, int $hargaBeli, int $jumlah, ?int $persetujuanId = null): SparepartDiagnosa
    {
        return SparepartDiagnosa::create([
            'id_struk'            => $struk->id,
            'id_sparepart'        => $this->sparePart->id,
            'jumlah'              => $jumlah,
            'harga_beli'          => $hargaBeli,
            'harga_jual'          => $hargaJual,
            'id_persetujuan'      => $persetujuanId,
            'waktu_dikeluarkan'   => now(),
            'dikonfirmasi_oleh'   => $this->admin->id,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // A. Formula KK: 100% kerugian layanan, teknisi 0%
    // ─────────────────────────────────────────────────────────────────────────
    public function test_a_formula_kk_kerugian_full_layanan(): void
    {
        $katKK = KategoriKerusakan::where('kode', 'KK')->firstOrFail();

        // KK harus punya persentase_teknisi=0, persentase_layanan=100
        $this->assertEquals(0,   $katKK->persentase_teknisi, 'KK persentase_teknisi harus 0');
        $this->assertEquals(100, $katKK->persentase_layanan,  'KK persentase_layanan harus 100');

        $struk       = $this->buatStrukSiapSelesai();
        $persetujuan = $this->buatPersetujuanSetuju($struk);
        $this->buatSparepartDiagnosa($struk, 50000, 30000, 1, $persetujuan->id);

        // Buat laporan KK dengan sparepart (modal Rp40.000)
        $laporanKK = KerusakanDiluarDiagnosa::create([
            'id_struk'             => $struk->id,
            'id_teknisi'           => $this->teknisiSenior->id,
            'deskripsi'            => 'Komponen rusak karena kecelakaan kerja SOP',
            'id_kategori_kerusakan'=> $katKK->id,
            'persen_potongan'      => 0,
            'id_admin_penentu'     => $this->admin->id,
            'waktu_ditentukan'     => now(),
        ]);

        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $laporanKK->id,
            'id_sparepart' => $this->sparePart->id,
            'jumlah'       => 2,
            'harga_beli'   => 20000,
            'harga_jual'   => 30000,
        ]);

        // Jalankan hitungUlangKerugianLaporan via tentukanKategoriAdmin
        $svc = app(DamageReportService::class);
        $laporanKK = $svc->tentukanKategoriAdmin($laporanKK, $this->admin, $katKK->id);

        $laporanKK->refresh();

        // Modal 2 × Rp20.000 = Rp40.000 — 100% kerugian layanan, teknisi 0
        $this->assertEquals(0,     $laporanKK->kerugian_teknisi, 'KK: kerugian teknisi harus 0');
        $this->assertEquals(40000, $laporanKK->kerugian_layanan,  'KK: kerugian layanan harus 100% modal');

        // Calculator harus ikut membaca kerugian
        $calc = app(ServiceCalculator::class)->calculateLive($struk);
        $this->assertEquals(0,     $calc['kerugian_teknisi'], 'calculateLive: kerugian_teknisi harus 0 untuk KK');
        $this->assertEquals(40000, $calc['kerugian_layanan'],  'calculateLive: kerugian_layanan harus Rp40.000 untuk KK');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // B. Formula KU: harga jual masuk tagihan pelanggan, bukan kerugian
    // ─────────────────────────────────────────────────────────────────────────
    public function test_b_formula_ku_harga_jual_ditagihkan_bukan_kerugian(): void
    {
        $katKU = KategoriKerusakan::where('kode', 'KU')->firstOrFail();

        $struk       = $this->buatStrukSiapSelesai(['tarif' => 30000]);
        $persetujuan = $this->buatPersetujuanSetuju($struk);
        // Sparepart diagnosa: harga jual Rp100.000, harga beli Rp60.000
        $this->buatSparepartDiagnosa($struk, 100000, 60000, 1, $persetujuan->id);

        // Laporan KU: sparepart harga jual Rp80.000
        $laporanKU = KerusakanDiluarDiagnosa::create([
            'id_struk'             => $struk->id,
            'id_teknisi'           => $this->teknisiSenior->id,
            'deskripsi'            => 'Casing retak karena risiko KU',
            'id_kategori_kerusakan'=> $katKU->id,
            'persen_potongan'      => 0,
            'id_admin_penentu'     => $this->admin->id,
            'waktu_ditentukan'     => now(),
        ]);

        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $laporanKU->id,
            'id_sparepart' => $this->sparePart->id,
            'jumlah'       => 1,
            'harga_beli'   => 50000,
            'harga_jual'   => 80000,
        ]);

        $svc       = app(DamageReportService::class);
        $laporanKU = $svc->tentukanKategoriAdmin($laporanKU, $this->admin, $katKU->id);

        $calc = app(ServiceCalculator::class)->calculateLive($struk);

        // Tagihan KU = harga JUAL × jumlah = Rp80.000
        $this->assertEquals(80000, $calc['tagihan_sparepart_ku'], 'KU: tagihan_sparepart_ku = harga_jual');

        // Kerugian keduanya = 0 (KU bukan kerugian sistem)
        $this->assertEquals(0, $calc['kerugian_teknisi'], 'KU: kerugian teknisi harus 0');
        $this->assertEquals(0, $calc['kerugian_layanan'],  'KU: kerugian layanan harus 0');

        // Basis = sparepart_diagnosa + tarif + tagihan_KU
        //       = 100.000 + 30.000 + 80.000 = 210.000
        $this->assertEquals(210000, $calc['basis'], 'Basis harus menyertakan tagihan KU');

        // Total yang harus dibayar = basis + jasa
        $expectedJasa   = (int) round(210000 * 20 / 100);  // 20% persentase_jasa
        $expectedTotal  = 210000 + $expectedJasa;
        $this->assertEquals($expectedTotal, $calc['total_yang_harus_dibayar'], 'Total bayar harus basis + jasa');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // C. Snapshot terkunci setelah tutupSelesai (dikunci_pada not null)
    // ─────────────────────────────────────────────────────────────────────────
    public function test_c_snapshot_terkunci_setelah_selesai(): void
    {
        $struk       = $this->buatStrukSiapSelesai(['tarif' => 25000, 'persentase_jasa' => 20]);
        $persetujuan = $this->buatPersetujuanSetuju($struk);
        $sp          = $this->buatSparepartDiagnosa($struk, 200000, 120000, 1, $persetujuan->id);

        // Bayar penuh agar sisa_bayar = 0
        $totalBayar = 200000 + 25000 + (int) round((200000 + 25000) * 20 / 100);
        \App\Models\Pembayaran::create([
            'id_struk' => $struk->id,
            'jenis'    => 'pelunasan',
            'jumlah'   => $totalBayar,
            'metode'   => 'transfer',
            'catatan'  => 'Pembayaran lunas test',
            'id_admin' => $this->admin->id,
        ]);

        $svc = app(SettlementService::class);
        $svc->tutupSelesai($struk, $this->admin);

        $struk->refresh();

        $this->assertNotNull($struk->dikunci_pada,                'dikunci_pada harus terisi setelah selesai');
        $this->assertNotNull($struk->snap_nominal_tarif,          'snap_nominal_tarif harus terisi');
        $this->assertNotNull($struk->snap_persentase_jasa,        'snap_persentase_jasa harus terisi');
        $this->assertNotNull($struk->snap_persen_teknisi,         'snap_persen_teknisi harus terisi');
        $this->assertNotNull($struk->snap_persen_layanan,         'snap_persen_layanan harus terisi');
        $this->assertNotNull($struk->snap_nominal_jasa,           'snap_nominal_jasa harus terisi');
        $this->assertNotNull($struk->snap_total_yang_harus_dibayar,'snap_total_yang_harus_dibayar harus terisi');

        // Nilai snapshot harus masuk akal
        $this->assertEquals(25000, $struk->snap_nominal_tarif, 'snap_nominal_tarif harus sama dengan tarif');
        $this->assertEquals(20,    $struk->snap_persentase_jasa, 'snap_persentase_jasa harus sama dengan persentase_jasa');
        $this->assertEquals('selesai', $struk->tahapan, 'tahapan harus selesai');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // D. Delete diblokir pada tahap perbaikan & setelahnya
    // ─────────────────────────────────────────────────────────────────────────
    public function test_d_delete_diblokir_pada_tahap_perbaikan(): void
    {
        $tahapanTerlarang = ['perbaikan', 'quality_control', 'penyerahan', 'selesai'];

        foreach ($tahapanTerlarang as $tahapan) {
            $struk = Struk::create([
                'kode_service'      => 'SRV-DEL-' . strtoupper($tahapan) . '-' . uniqid(),
                'id_pelanggan'      => $this->pelanggan->id,
                'id_teknisi'        => $this->teknisiSenior->id,
                'id_admin'          => $this->admin->id,
                'kategori_barang'   => 'hp',
                'merek_tipe'        => 'Test Delete',
                'keluhan'           => 'Test',
                'kondisi_fisik'     => 'Normal',
                'jenis_service'     => 'ringan',
                'tahapan'           => $tahapan,
                'status_pengerjaan' => 'diproses',
                'tarif'             => 10000,
                'persentase_jasa'   => 20,
            ]);

            // Admin mencoba hapus struk yang sudah melewati tahap penerima
            $res = $this->actingAs($this->admin)
                ->delete(route('struk.destroy', $struk));

            // Harus ditolak (403 atau redirect dengan error), bukan 200
            $this->assertTrue(
                in_array($res->status(), [302, 403]),
                "Delete pada tahapan '{$tahapan}' seharusnya diblokir (got {$res->status()})"
            );

            // Struk harus masih ada di DB
            $this->assertDatabaseHas('struk', [
                'id'             => $struk->id,
                'deleted_at'     => null,
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // E. riwayat_dp: catatan tercatat saat persetujuan disetujui (jika wajib_dp)
    // ─────────────────────────────────────────────────────────────────────────
    public function test_e_riwayat_dp_tercatat_saat_persetujuan_setuju(): void
    {
        $struk = Struk::create([
            'kode_service'      => 'SRV-DP-' . uniqid(),
            'id_pelanggan'      => $this->pelanggan->id,
            'id_teknisi'        => $this->teknisiSenior->id,
            'id_admin'          => $this->admin->id,
            'kategori_barang'   => 'hp',
            'merek_tipe'        => 'Test DP',
            'keluhan'           => 'Test DP',
            'kondisi_fisik'     => 'Normal',
            'jenis_service'     => 'berat',
            'tahapan'           => 'menunggu_persetujuan',
            'status_pengerjaan' => 'diproses',
            'tarif'             => 20000,
            'persentase_jasa'   => 20,
            'wajib_dp'          => false,
            'nominal_dp_diminta'=> 0,
        ]);

        // Diagnosa dengan wajib_dp=true dan nominal_dp=50000
        Diagnosa::create([
            'id_struk'             => $struk->id,
            'id_teknisi'           => $this->teknisiSenior->id,
            'hasil_diagnosa'       => 'Perlu penggantian baterai',
            'catatan_kondisi'      => 'Normal',
            'tanggal_diagnosa'     => now(),
            'wajib_dp'             => true,
            'nominal_dp'           => 50000,
            'tagihan_sparepart'    => 100000,
            'keuntungan_sparepart' => 40000,
        ]);

        Persetujuan::create([
            'id_struk'          => $struk->id,
            'keputusan'         => 'menunggu',
            'status_pengajuan'  => 'aktif',
            'versi'             => 1,
            'cara'              => 'pelanggan',
            'estimasi_tanpa_ku' => 120000,
            'estimasi_dengan_ku'=> 120000,
        ]);

        $svc = app(\App\Services\ApprovalService::class);
        $svc->prosesPersetujuan(
            $struk,
            $this->admin,
            'setuju',
            'diwakili_admin',
            'Konfirmasi via telepon'
        );

        $struk->refresh();

        // Nominal DP harus tersalin ke struk
        $this->assertEquals(50000, $struk->nominal_dp, 'nominal_dp di struk harus tersalin dari diagnosa');

        // Riwayat DP harus tercatat
        $this->assertDatabaseHas('riwayat_dp', [
            'id_struk'    => $struk->id,
            'id_pelanggan'=> $this->pelanggan->id,
            'nominal_dp'  => 50000,
            'dp_masuk'    => 0,     // false → 0 di SQLite
            'metode'      => 'ekspektasi',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // F. Formula basis: sparepart_diagnosa + tarif + tagihan_KU
    // ─────────────────────────────────────────────────────────────────────────
    public function test_f_formula_basis_benar(): void
    {
        $katKU = KategoriKerusakan::where('kode', 'KU')->firstOrFail();

        $struk       = $this->buatStrukSiapSelesai(['tarif' => 30000, 'persentase_jasa' => 20]);
        $persetujuan = $this->buatPersetujuanSetuju($struk);

        // Sparepart diagnosa: Rp150.000 harga jual
        $this->buatSparepartDiagnosa($struk, 150000, 90000, 1, $persetujuan->id);

        // Laporan KU: Rp70.000 harga jual
        $laporanKU = KerusakanDiluarDiagnosa::create([
            'id_struk'             => $struk->id,
            'id_teknisi'           => $this->teknisiSenior->id,
            'deskripsi'            => 'Komponen KU test',
            'id_kategori_kerusakan'=> $katKU->id,
            'persen_potongan'      => 0,
            'id_admin_penentu'     => $this->admin->id,
            'waktu_ditentukan'     => now(),
        ]);

        PenggunaanSparepartDiluarDiagnosa::create([
            'id_kerusakan_diluar_diagnosa' => $laporanKU->id,
            'id_sparepart' => $this->sparePart->id,
            'jumlah'       => 1,
            'harga_beli'   => 40000,
            'harga_jual'   => 70000,
        ]);

        app(DamageReportService::class)->tentukanKategoriAdmin($laporanKU, $this->admin, $katKU->id);

        $calc = app(ServiceCalculator::class)->calculateLive($struk);

        // Basis = 150.000 + 30.000 + 70.000 = 250.000
        $expectedBasis = 150000 + 30000 + 70000;
        $this->assertEquals($expectedBasis, $calc['basis'], 'Basis harus = sparepart_diagnosa + tarif + tagihan_KU');

        // Jasa = round(250.000 × 20%) = 50.000
        $expectedJasa = (int) round($expectedBasis * 20 / 100);
        $this->assertEquals($expectedJasa, $calc['nominal_jasa'], 'nominal_jasa harus round(basis × %jasa)');

        // Total bayar = basis + jasa = 250.000 + 50.000 = 300.000
        $this->assertEquals($expectedBasis + $expectedJasa, $calc['total_yang_harus_dibayar'], 'Total bayar = basis + jasa');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // G. Pembagian jasa menggunakan tabel persentase_pembagian_jasa
    // ─────────────────────────────────────────────────────────────────────────
    public function test_g_pembagian_jasa_menggunakan_tabel_konfigurasi(): void
    {
        // Default dari seeder: Teknisi=80, Layanan=20
        $pTek = PersentasePembagianJasa::persenTeknisi();
        $pLay = PersentasePembagianJasa::persenLayanan();

        $this->assertEquals(80, $pTek, 'Default persen teknisi harus 80');
        $this->assertEquals(20, $pLay, 'Default persen layanan harus 20');
        $this->assertEquals(100, $pTek + $pLay, 'Total persen harus 100');

        $struk       = $this->buatStrukSiapSelesai(['tarif' => 20000, 'persentase_jasa' => 20]);
        $persetujuan = $this->buatPersetujuanSetuju($struk);
        $this->buatSparepartDiagnosa($struk, 100000, 60000, 1, $persetujuan->id);

        $calc = app(ServiceCalculator::class)->calculateLive($struk);

        // basis = 100.000 + 20.000 = 120.000; jasa = round(120.000 × 20%) = 24.000
        $basis = 120000;
        $jasa  = (int) round($basis * 20 / 100);  // 24.000

        $expectedBagianTek = (int) floor($jasa * $pTek / 100);  // floor(24000 × 80/100) = 19200
        $expectedBagianLay = $jasa - $expectedBagianTek;         // 24000 - 19200 = 4800

        $this->assertEquals($expectedBagianTek, $calc['bagian_teknisi'], 'Bagian teknisi dari jasa salah');
        $this->assertEquals($expectedBagianLay, $calc['bagian_layanan'],  'Bagian layanan dari jasa salah');
        $this->assertEquals($jasa, $calc['nominal_jasa'], 'nominal_jasa salah');

        // Ubah konfigurasi: Teknisi=70, Layanan=30
        PersentasePembagianJasa::where('nama_komisi', 'Teknisi')->update(['persentase' => 70]);
        PersentasePembagianJasa::where('nama_komisi', 'Layanan')->update(['persentase' => 30]);

        $calc2 = app(ServiceCalculator::class)->calculateLive($struk);

        $expectedBagianTek2 = (int) floor($jasa * 70 / 100);
        $expectedBagianLay2 = $jasa - $expectedBagianTek2;

        $this->assertEquals($expectedBagianTek2, $calc2['bagian_teknisi'], 'Bagian teknisi setelah ubah konfigurasi salah');
        $this->assertEquals($expectedBagianLay2, $calc2['bagian_layanan'],  'Bagian layanan setelah ubah konfigurasi salah');
    }
}
