<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\Sparepart;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use App\Services\ApprovalService;
use App\Services\DamageReportService;
use App\Services\DiagnosaService;
use App\Services\ReceiptService;
use App\Services\StockService;
use App\Services\WorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Tahap6PengerjaanStokQcKerusakanTest extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisiJunior;
    protected Akun $teknisiSenior;
    protected Akun $pelanggan;
    protected Sparepart $sparepartLcd;
    protected Sparepart $sparepartBaterai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = Akun::where('username', 'owner@service.test')->firstOrFail();
        $this->teknisiJunior = Akun::where('username', 'junior@service.test')->firstOrFail();
        $this->teknisiSenior = Akun::where('username', 'senior@service.test')->firstOrFail();
        $this->pelanggan = Akun::where('username', 'pelanggan@service.test')->firstOrFail();

        $this->sparepartLcd = Sparepart::where('nama_sparepart', 'like', '%LCD%')->firstOrFail();
        $this->sparepartBaterai = Sparepart::where('nama_sparepart', 'like', '%Baterai%')->firstOrFail();
    }

    /**
     * Test E: Pengeluaran Stok Sparepart, Larangan Dobel Pengeluaran, Larangan Stok Minus, & Pengembalian Stok.
     */
    public function test_e_pengeluaran_stok_sparepart_diagnosa_dan_pengembalian(): void
    {
        // 1. Buat struk service ringan yang sudah disetujui otomatis
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung A20',
            'keluhan' => 'Layar retak butuh ganti LCD',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 350000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 30,
        ], $this->admin->id);

        $struk = $strukResult['struk'];
        app(WorkflowService::class)->transisiTahapan($struk, 'perbaikan', $this->teknisiSenior);
        $struk->refresh();

        // Buat item sparepart_diagnosa 1 unit LCD
        $stokAwal = $this->sparepartLcd->stok;
        $spd = SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $this->sparepartLcd->id,
            'jumlah' => 1,
            'harga_beli' => $this->sparepartLcd->harga_beli,
            'harga_jual' => $this->sparepartLcd->harga_jual,
        ]);

        // 2. Teknisi mengeluarkan stok sparepart
        $responseKeluarkan = $this->actingAs($this->teknisiSenior)->post(route('stok.diagnosa.keluarkan', [$struk, $spd]));
        $responseKeluarkan->assertRedirect(route('struk.show', $struk));

        $this->sparepartLcd->refresh();
        $spd->refresh();

        // Stok berkurang 1
        $this->assertEquals($stokAwal - 1, $this->sparepartLcd->stok);
        $this->assertNotNull($spd->waktu_dikeluarkan);

        // Mutasi stok tercatat sebagai 'pakai_diagnosa'
        $this->assertDatabaseHas('mutasi_stok', [
            'id_sparepart' => $this->sparepartLcd->id,
            'id_struk' => $struk->id,
            'id_sparepart_diagnosa' => $spd->id,
            'jenis' => 'pakai_diagnosa',
            'jumlah' => -1,
        ]);

        // 3. Larangan dobel pengeluaran (tidak boleh dikeluarkan dua kali)
        $this->assertThrows(function () use ($spd) {
            app(StockService::class)->keluarkanStokDiagnosa($spd->id, $this->teknisiSenior->id);
        }, ValidationException::class);

        // 4. Larangan stok minus (jika stok tidak cukup)
        $this->sparepartLcd->stok = 0;
        $this->sparepartLcd->save();

        $spdLain = SparepartDiagnosa::create([
            'id_struk' => $struk->id,
            'id_sparepart' => $this->sparepartLcd->id,
            'jumlah' => 2,
            'harga_beli' => $this->sparepartLcd->harga_beli,
            'harga_jual' => $this->sparepartLcd->harga_jual,
        ]);

        $this->assertThrows(function () use ($spdLain) {
            app(StockService::class)->keluarkanStokDiagnosa($spdLain->id, $this->teknisiSenior->id);
        }, ValidationException::class);

        // 5. Pengembalian ke stok jika batal digunakan
        $stokSebelumKembali = $this->sparepartLcd->stok;
        $responseKembalikan = $this->actingAs($this->admin)->post(route('stok.diagnosa.kembalikan', [$struk, $spd]), [
            'alasan' => 'Unit batal pakai LCD ini, dikembalikan ke rak.',
        ]);
        $responseKembalikan->assertRedirect(route('struk.show', $struk));

        $this->sparepartLcd->refresh();
        $spd->refresh();

        // Stok bertambah kembali
        $this->assertEquals($stokSebelumKembali + 1, $this->sparepartLcd->stok);
        $this->assertNotNull($spd->waktu_dikembalikan);

        $this->assertDatabaseHas('mutasi_stok', [
            'id_sparepart' => $this->sparepartLcd->id,
            'jenis' => 'pengembalian',
            'jumlah' => 1,
        ]);
    }

    /**
     * Test F: 5 Golongan Laporan Kerusakan di Luar Diagnosa & Proteksi Kebocoran Data (Modul 6).
     */
    public function test_f_laporan_kerusakan_lima_kategori_dan_proteksi_data_pelanggan(): void
    {
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Asus ZenBook',
            'keluhan' => 'Engsel macet',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 200000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 14,
        ], $this->admin->id);

        $struk = $strukResult['struk'];

        $katCD = KategoriKerusakan::where('kode', 'CD')->firstOrFail();
        $katKK = KategoriKerusakan::where('kode', 'KK')->firstOrFail();
        $katKU = KategoriKerusakan::where('kode', 'KU')->firstOrFail();
        $katKR = KategoriKerusakan::where('kode', 'KR')->firstOrFail();
        $katKB = KategoriKerusakan::where('kode', 'KB')->firstOrFail();

        // 1. Buat Laporan KU (Kondisi Unit Berisiko)
        $laporanKU = app(DamageReportService::class)->buatLaporan($struk, $this->teknisiSenior, [
            'deskripsi' => 'Casing engsel rapuh pecah saat dibuka sesuai risiko awal.',
            'id_kategori_kerusakan' => $katKU->id,
        ]);

        // 2. Buat Laporan KB (Kelalaian Teknisi Berat)
        $laporanKB = app(DamageReportService::class)->buatLaporan($struk, $this->teknisiSenior, [
            'deskripsi' => 'Kabel fleksibel touchpad tersobek obeng teknisi.',
            'id_kategori_kerusakan' => $katKB->id,
            'spareparts' => [
                ['id_sparepart' => $this->sparepartBaterai->id, 'jumlah' => 1],
            ],
        ]);

        // Verifikasi potongan jatah teknisi default untuk KB sesuai database seeder (50%)
        $this->assertEquals($katKB->persen_potongan, $laporanKB->persen_potongan);

        // 3. PROTEKSI DATA: Pelanggan membuka halaman struk
        $resPelangganStruk = $this->actingAs($this->pelanggan)->get(route('struk.show', $struk));
        $resPelangganStruk->assertStatus(200);

        // Pelanggan BISA melihat laporan KU
        $resPelangganStruk->assertSee('Casing engsel rapuh pecah');

        // Pelanggan TIDAK BISA melihat laporan KB di halaman struk (Bagian 2 & Modul 6)
        $resPelangganStruk->assertDontSee('Kabel fleksibel touchpad tersobek');

        // 4. PROTEKSI DATA: Pelanggan mengakses langsung URL detail laporan
        // Mengakses laporan KU -> 200 OK
        $this->actingAs($this->pelanggan)->get(route('laporan.show', [$struk, $laporanKU]))
            ->assertStatus(200)
            ->assertSee('Casing engsel rapuh pecah');

        // Mengakses laporan non-KU (KB) langsung -> 403 FORBIDDEN!
        $this->actingAs($this->pelanggan)->get(route('laporan.show', [$struk, $laporanKB]))
            ->assertStatus(403);

        // 5. Admin & Teknisi bisa mengakses laporan KB
        $this->actingAs($this->admin)->get(route('laporan.show', [$struk, $laporanKB]))
            ->assertStatus(200)
            ->assertSee('Kabel fleksibel touchpad tersobek');

        $this->actingAs($this->teknisiSenior)->get(route('laporan.show', [$struk, $laporanKB]))
            ->assertStatus(200)
            ->assertSee('Kabel fleksibel touchpad tersobek');

        // 6. Pengeluaran sparepart untuk menutup kerusakan luar diagnosa
        $penggunaan = $laporanKB->penggunaanSparepart()->firstOrFail();
        $stokAwalBaterai = $this->sparepartBaterai->stok;

        $this->actingAs($this->teknisiSenior)->post(route('stok.luar_diagnosa.keluarkan', [$struk, $penggunaan]));
        $this->sparepartBaterai->refresh();
        $penggunaan->refresh();

        $this->assertEquals($stokAwalBaterai - 1, $this->sparepartBaterai->stok);
        $this->assertNotNull($penggunaan->waktu_dikeluarkan);

        $this->assertDatabaseHas('mutasi_stok', [
            'id_sparepart' => $this->sparepartBaterai->id,
            'id_penggunaan' => $penggunaan->id,
            'jenis' => 'pakai_luar_diagnosa',
            'jumlah' => -1,
        ]);
    }

    /**
     * Test G: Quality Control (QC Lolos -> Penyerahan, QC Gagal -> Kembali ke Perbaikan).
     */
    public function test_g_alur_quality_control_lolos_dan_gagal(): void
    {
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Oppo Reno 4',
            'keluhan' => 'Baterai kembung',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 250000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 14,
        ], $this->admin->id);

        $struk = $strukResult['struk'];
        app(WorkflowService::class)->transisiTahapan($struk, 'perbaikan', $this->teknisiJunior);
        $struk->refresh();

        // 1. Masuk ke Quality Control (QC)
        $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'quality_control',
            'alasan' => 'Perbaikan selesai, uji kelayakan unit.',
        ]);
        $struk->refresh();
        $this->assertEquals('quality_control', $struk->tahapan);

        // 2. Gagal QC -> Dikembalikan ke perbaikan
        $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'perbaikan',
            'alasan' => 'Ditemukan casing belum presisi sempurna setelah ganti baterai.',
        ]);
        $struk->refresh();
        $this->assertEquals('perbaikan', $struk->tahapan);

        // 3. Perbaikan ulang selesai -> Masuk QC lagi
        $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'quality_control',
            'alasan' => 'Presisi casing diperbaiki.',
        ]);
        $struk->refresh();
        $this->assertEquals('quality_control', $struk->tahapan);

        // 4. Lolos QC -> Masuk tahap penyerahan
        $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'penyerahan',
            'alasan' => 'Semua fungsi normal dan presisi.',
        ]);
        $struk->refresh();
        $this->assertEquals('penyerahan', $struk->tahapan);
        $this->assertNotNull($struk->tanggal_penyerahan);
        $this->assertNotNull($struk->tanggal_garansi_berakhir);
    }
}
