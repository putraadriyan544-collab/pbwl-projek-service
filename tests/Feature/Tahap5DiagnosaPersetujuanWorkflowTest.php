<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Sparepart;
use App\Models\Struk;
use App\Models\TingkatKerumitan;
use App\Services\ApprovalService;
use App\Services\DiagnosaService;
use App\Services\PaymentService;
use App\Services\ReceiptService;
use App\Services\WorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Tahap5DiagnosaPersetujuanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisiJunior;
    protected Akun $teknisiSenior;
    protected Akun $pelanggan;
    protected Sparepart $sparepartLcd;
    protected TingkatKerumitan $kerumitanSedang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = Akun::where('username', 'owner@service.test')->firstOrFail();
        $this->teknisiJunior = Akun::where('username', 'junior@service.test')->firstOrFail();
        $this->teknisiSenior = Akun::where('username', 'senior@service.test')->firstOrFail();
        $this->pelanggan = Akun::where('username', 'pelanggan@service.test')->firstOrFail();
        $this->sparepartLcd = Sparepart::firstOrFail();
        $this->kerumitanSedang = TingkatKerumitan::find(2) ?? TingkatKerumitan::firstOrFail();
    }

    /**
     * Test A: Alur Service Ringan (Otomatis Disetujui -> Perbaikan -> QC -> Penyerahan -> Selesai).
     */
    public function test_a_alur_service_ringan_tanpa_diagnosa_tambahan(): void
    {
        // 1. Buat struk service ringan tanpa DP
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Xiaomi Redmi 9',
            'keluhan' => 'Ganti tombol power fleksibel',
            'kondisi_fisik' => 'Normal pemakaian',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 80000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 14,
        ], $this->admin->id);

        $struk = $strukResult['struk'];

        // Cek otomatis disetujui (Bagian 4)
        $this->assertEquals('penerimaan', $struk->tahapan);
        $this->assertDatabaseHas('persetujuan', [
            'id_struk' => $struk->id,
            'versi' => 1,
            'cara' => 'otomatis',
            'keputusan' => 'setuju',
        ]);

        // 2. Teknisi memindahkan ke perbaikan
        $responsePerbaikan = $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'perbaikan',
            'alasan' => 'Mulai pengerjaan service ringan.',
        ]);
        $responsePerbaikan->assertRedirect(route('struk.show', $struk));
        $struk->refresh();
        $this->assertEquals('perbaikan', $struk->tahapan);

        // 3. Teknisi menyelesaikan perbaikan dan memindahkan ke Quality Control (QC)
        $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'quality_control',
            'alasan' => 'Selesai perbaikan tombol power.',
        ]);
        $struk->refresh();
        $this->assertEquals('quality_control', $struk->tahapan);

        // 4. Teknisi lolos QC dan memindahkan ke Penyerahan
        $this->actingAs($this->teknisiJunior)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'penyerahan',
            'alasan' => 'Unit lolos uji QC.',
        ]);
        $struk->refresh();
        $this->assertEquals('penyerahan', $struk->tahapan);
        $this->assertNotNull($struk->tanggal_penyerahan);

        // 5. Admin menyelesaikan service
        $this->actingAs($this->admin)->post(route('workflow.tahapan', $struk), [
            'target_tahapan' => 'selesai',
            'alasan' => 'Unit diambil dan diselesaikan.',
        ]);
        $struk->refresh();
        $this->assertEquals('selesai', $struk->tahapan);
        $this->assertEquals('selesai', $struk->status_pengerjaan);
        $this->assertNotNull($struk->tanggal_selesai);
    }

    /**
     * Test B: Alur Service Berat (Diagnosa -> Kerumitan -> Persetujuan -> Pembayaran DP -> Perbaikan).
     */
    public function test_b_alur_service_berat_dengan_persetujuan_dan_wajib_dp(): void
    {
        // 1. Buat struk service berat dengan wajib DP Rp100.000
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Dell Latitude 7490',
            'keluhan' => 'Mati total tidak merespon charger',
            'kondisi_fisik' => 'Ada retak halus di bezel',
            'jenis_service' => 'berat',
            'perkiraan_biaya' => 600000,
            'wajib_dp' => true,
            'nominal_dp_diminta' => 100000,
            'lama_garansi_hari' => 30,
        ], $this->admin->id);

        $struk = $strukResult['struk'];
        $this->assertEquals('penerimaan', $struk->tahapan);

        // 2. Teknisi mengisi diagnosa primer
        $responseDiagnosa = $this->actingAs($this->teknisiSenior)->post(route('diagnosa.store', $struk), [
            'hasil_diagnosa' => 'Kapasitor jalur 19V short to ground, butuh penggantian part dan re-soldering',
            'catatan_kondisi' => 'Motherboard bersih dari korosi cairan',
            'id_kerumitan_usulan' => $this->kerumitanSedang->id,
            'spareparts' => [
                ['id_sparepart' => $this->sparepartLcd->id, 'jumlah' => 1],
            ],
            'risiko_unit' => [
                [
                    'bagian' => 'Konektor baterai rapuh',
                    'keterangan_risiko' => 'Pin konektor aus, rentan patah saat dilepas',
                    'id_sparepart' => $this->sparepartLcd->id,
                    'jumlah' => 1,
                ],
            ],
        ]);
        $responseDiagnosa->assertRedirect(route('struk.show', $struk));

        $struk->refresh();
        // Berpindah ke tahapan menunggu_persetujuan
        $this->assertEquals('menunggu_persetujuan', $struk->tahapan);
        $this->assertDatabaseHas('persetujuan', [
            'id_struk' => $struk->id,
            'versi' => 1,
            'status_pengajuan' => 'aktif',
            'keputusan' => 'menunggu',
        ]);

        // 3. Verifikasi unit BELUM BISA masuk tahap perbaikan sebelum disetujui
        $this->expectException(ValidationException::class);
        app(WorkflowService::class)->transisiTahapan($struk, 'perbaikan', $this->teknisiSenior);
    }

    /**
     * Lanjutan Test B: Admin menetapkan kerumitan, persetujuan disetujui, DP dibayar, lalu masuk perbaikan.
     */
    public function test_b_lanjutan_persetujuan_dan_pembayaran_dp_membuka_tahap_perbaikan(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-BERAT-01',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Dell Vostro',
            'keluhan' => 'Mati total',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'berat',
            'tahapan' => 'diagnosa',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 500000,
            'wajib_dp' => true,
            'nominal_dp_diminta' => 100000,
            'lama_garansi_hari' => 30,
        ]);

        // Simpan diagnosa primer
        app(DiagnosaService::class)->simpanDiagnosaPrimer($struk, $this->teknisiSenior, [
            'hasil_diagnosa' => 'IC PWM Rusak',
            'id_kerumitan_usulan' => $this->kerumitanSedang->id,
        ]);

        $struk->refresh();
        $this->assertEquals('menunggu_persetujuan', $struk->tahapan);

        // 1. Admin menetapkan kerumitan definitif
        $this->actingAs($this->admin)->post(route('workflow.kerumitan', $struk), [
            'id_kerumitan' => $this->kerumitanSedang->id,
        ]);
        $struk->refresh();
        $this->assertEquals($this->kerumitanSedang->id, $struk->id_kerumitan);

        // 2. Pelanggan menyetujui perbaikan
        $responseSetuju = $this->actingAs($this->pelanggan)->post(route('persetujuan.store', $struk), [
            'keputusan' => 'setuju',
            'catatan' => 'Silakan dikerjakan.',
            'setuju_ku' => true,
        ]);
        $responseSetuju->assertRedirect(route('struk.show', $struk));

        $struk->refresh();
        // Karena wajib DP dan DP belum dibayar, unit masih tertahan di menunggu_persetujuan
        $this->assertEquals('menunggu_persetujuan', $struk->tahapan);

        // Coba teknisi paksa masuk perbaikan sebelum DP lunas -> ditolak
        $this->assertThrows(function () use ($struk) {
            app(WorkflowService::class)->transisiTahapan($struk, 'perbaikan', $this->teknisiSenior);
        }, ValidationException::class);

        // 3. Admin mencatat pembayaran DP
        $responseDp = $this->actingAs($this->admin)->post(route('pembayaran.dp.store', $struk), [
            'jumlah' => 100000,
            'metode' => 'transfer',
            'catatan' => 'DP transfer via BCA',
        ]);
        $responseDp->assertRedirect(route('struk.show', $struk));

        $struk->refresh();
        // Setelah DP lunas & persetujuan setuju, unit otomatis/bisa masuk tahap perbaikan!
        $this->assertEquals('perbaikan', $struk->tahapan);
    }

    /**
     * Test C: Diagnosa Tambahan Saat Perbaikan Mengembalikan Tahapan ke Menunggu Persetujuan.
     */
    public function test_c_diagnosa_tambahan_memundurkan_tahapan_ke_menunggu_persetujuan(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-BERAT-02',
            'id_pelanggan' => $this->pelanggan->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'HP Pavilion',
            'keluhan' => 'No Display',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'berat',
            'tahapan' => 'diagnosa',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 400000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 30,
        ]);

        // Simpan diagnosa awal & persetujuan awal
        app(DiagnosaService::class)->simpanDiagnosaPrimer($struk, $this->teknisiSenior, [
            'hasil_diagnosa' => 'RAM kotor',
        ]);
        $struk->refresh();

        // Disetujui pelanggan -> masuk perbaikan
        app(ApprovalService::class)->prosesPersetujuan($struk, $this->pelanggan, 'setuju', 'pelanggan');
        $struk->refresh();
        $this->assertEquals('perbaikan', $struk->tahapan);

        // Saat perbaikan, teknisi menemukan kerusakan baru (Diagnosa Tambahan)
        $responseTambahan = $this->actingAs($this->teknisiSenior)->post(route('diagnosa.tambahan.store', $struk), [
            'temuan' => 'Ditemukan korsleting pada chipset grafik saat diuji beban.',
            'id_kerumitan_usulan' => $this->kerumitanSedang->id,
            'spareparts' => [
                ['id_sparepart' => $this->sparepartLcd->id, 'jumlah' => 1],
            ],
        ]);
        $responseTambahan->assertRedirect(route('struk.show', $struk));

        $struk->refresh();
        // Tahapan harus MUNDUR kembali ke menunggu_persetujuan (Bagian 6 & Test C)
        $this->assertEquals('menunggu_persetujuan', $struk->tahapan);

        // Versi persetujuan lama digantikan, versi 2 berstatus aktif
        $this->assertDatabaseHas('persetujuan', [
            'id_struk' => $struk->id,
            'versi' => 1,
            'status_pengajuan' => 'digantikan',
        ]);
        $this->assertDatabaseHas('persetujuan', [
            'id_struk' => $struk->id,
            'versi' => 2,
            'status_pengajuan' => 'aktif',
            'keputusan' => 'menunggu',
        ]);

        // Teknisi tidak boleh loncat langsung ke QC sebelum versi 2 disetujui
        $this->assertThrows(function () use ($struk) {
            app(WorkflowService::class)->transisiTahapan($struk, 'quality_control', $this->teknisiSenior);
        }, ValidationException::class);

        // Setelah versi 2 disetujui, unit kembali dapat dikerjakan ke perbaikan
        app(ApprovalService::class)->prosesPersetujuan($struk, $this->pelanggan, 'setuju', 'pelanggan');
        $struk->refresh();
        $this->assertEquals('perbaikan', $struk->tahapan);
    }

    /**
     * Test D: Transisi Tahapan Tidak Sah Ditolak (State Machine & Hak Akses).
     */
    public function test_d_transisi_tahapan_tidak_sah_dan_tanpa_hak_akses_ditolak(): void
    {
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Oppo A15',
            'keluhan' => 'Bootloop',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 100000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 7,
        ], $this->admin->id);

        $struk = $strukResult['struk'];

        // 1. Teknisi mencoba menutup struk ke selesai -> Ditolak (hanya admin yang boleh menutup struk)
        $this->assertThrows(function () use ($struk) {
            app(WorkflowService::class)->transisiTahapan($struk, 'selesai', $this->teknisiJunior);
        }, ValidationException::class);

        // 2. Lompat tahapan tidak sah: dari penerimaan langsung ke quality_control -> Ditolak
        $this->assertThrows(function () use ($struk) {
            app(WorkflowService::class)->transisiTahapan($struk, 'quality_control', $this->teknisiJunior);
        }, ValidationException::class);

        // 3. Gagal QC dapat dikembalikan ke perbaikan
        $struk->tahapan = 'quality_control';
        $struk->save();

        app(WorkflowService::class)->transisiTahapan($struk, 'perbaikan', $this->teknisiJunior, 'Gagal QC');
        $struk->refresh();
        $this->assertEquals('perbaikan', $struk->tahapan);
    }

    /**
     * Uji Pelanggan Membatalkan Service Setelah Hasil Diagnosa Keluar.
     */
    public function test_pelanggan_dapat_membatalkan_service_setelah_hasil_diagnosa_keluar(): void
    {
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Acer Swift 3',
            'keluhan' => 'Mati mendadak',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'berat',
            'perkiraan_biaya' => 800000,
            'persen_biaya_diagnosa' => 5,
            'wajib_dp' => false,
            'lama_garansi_hari' => 14,
        ], $this->admin->id);

        $struk = $strukResult['struk'];

        // Teknisi mengisi diagnosa primer -> masuk ke menunggu_persetujuan
        app(DiagnosaService::class)->simpanDiagnosaPrimer($struk, $this->teknisiSenior, [
            'hasil_diagnosa' => 'Motherboard terbakar parah, harus ganti mesin utuh',
            'id_kerumitan_usulan' => $this->kerumitanSedang->id,
        ]);

        $struk->refresh();
        $this->assertEquals('menunggu_persetujuan', $struk->tahapan);

        // Pelanggan membatalkan perbaikan karena biaya penggantian terlalu mahal
        $response = $this->actingAs($this->pelanggan)->post(route('persetujuan.store', $struk), [
            'keputusan' => 'tolak',
            'catatan' => 'Biaya ganti motherboard terlalu tinggi, saya batalkan service.',
        ]);
        $response->assertRedirect(route('struk.show', $struk));

        $struk->refresh();
        // Struk berpindah ke tahapan dibatalkan & status pengerjaan selesai
        $this->assertEquals('dibatalkan', $struk->tahapan);
        $this->assertEquals('selesai', $struk->status_pengerjaan);
        $this->assertStringContainsString('Pembatalan service oleh pelanggan', $struk->alasan_batal);

        // Biaya diagnosa (5% dari Rp800.000 = Rp40.000) tercatat di snapshot
        $persetujuan = $struk->persetujuan()->latest('versi')->firstOrFail();
        $this->assertEquals('tolak', $persetujuan->keputusan);
        $this->assertEquals('pelanggan', $persetujuan->cara);
        $this->assertEquals(40000, $persetujuan->snapshot_estimasi['biaya_diagnosa_batal'] ?? null);
    }

    /**
     * Uji Admin Mewakili Persetujuan Pelanggan Dengan Saluran Komunikasi.
     */
    public function test_admin_dapat_mewakili_persetujuan_pelanggan_dengan_saluran_komunikasi(): void
    {
        $strukResult = app(ReceiptService::class)->createReceipt([
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Lenovo Legion',
            'keluhan' => 'Overheat & fan mati',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'berat',
            'perkiraan_biaya' => 500000,
            'wajib_dp' => false,
            'lama_garansi_hari' => 30,
        ], $this->admin->id);

        $struk = $strukResult['struk'];

        app(DiagnosaService::class)->simpanDiagnosaPrimer($struk, $this->teknisiSenior, [
            'hasil_diagnosa' => 'Fan pendingin macet total',
            'id_kerumitan_usulan' => $this->kerumitanSedang->id,
        ]);

        $struk->refresh();
        $this->assertEquals('menunggu_persetujuan', $struk->tahapan);

        // Admin mewakili persetujuan setelah konfirmasi via WhatsApp
        $response = $this->actingAs($this->admin)->post(route('persetujuan.store', $struk), [
            'keputusan' => 'setuju',
            'saluran_komunikasi' => 'whatsapp',
            'catatan' => 'Pelanggan telah mengonfirmasi setuju via chat WhatsApp resmi toko.',
        ]);
        $response->assertRedirect(route('struk.show', $struk));

        $struk->refresh();
        // Unit masuk tahap perbaikan
        $this->assertEquals('perbaikan', $struk->tahapan);

        $persetujuan = $struk->persetujuan()->latest('versi')->firstOrFail();
        $this->assertEquals('setuju', $persetujuan->keputusan);
        $this->assertEquals('diwakili_admin', $persetujuan->cara);
        $this->assertEquals('whatsapp', $persetujuan->snapshot_estimasi['saluran_komunikasi'] ?? null);
    }
}
