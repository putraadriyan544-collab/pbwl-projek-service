<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Diagnosa;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\Pembayaran;
use App\Models\Persetujuan;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap4PenerimaanStrukTest extends TestCase
{
    use RefreshDatabase;

    protected Akun $admin;
    protected Akun $teknisiJunior;
    protected Akun $teknisiSenior;
    protected Akun $pelanggan1;
    protected Akun $pelanggan2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = Akun::where('username', 'owner@service.test')->firstOrFail();
        $this->teknisiJunior = Akun::where('username', 'junior@service.test')->firstOrFail();
        $this->teknisiSenior = Akun::where('username', 'senior@service.test')->firstOrFail();
        $this->pelanggan1 = Akun::where('username', 'pelanggan@service.test')->firstOrFail();
        $this->pelanggan2 = Akun::where('username', 'pelanggan2@service.test')->firstOrFail();
    }

    public function test_hanya_admin_dapat_membuka_form_penerimaan_unit(): void
    {
        $this->actingAs($this->admin)->get(route('struk.create'))->assertStatus(200);

        $this->actingAs($this->teknisiJunior)->get(route('struk.create'))->assertStatus(403);
        $this->actingAs($this->pelanggan1)->get(route('struk.create'))->assertStatus(403);
    }

    public function test_admin_dapat_membuat_struk_baru_dengan_pelanggan_terdaftar(): void
    {
        $payload = [
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Lenovo ThinkPad T480',
            'keluhan' => 'Layar bergaris dan engsel longgar',
            'kondisi_fisik' => 'Baut lengkap, ada lecet pemakaian pada cover luar',
            'jenis_service' => 'berat',
            'estimasi_tanggal_diagnosa' => now()->addDays(2)->format('Y-m-d'),
            'estimasi_waktu_perbaikan' => '3 hari kerja',
            'perkiraan_biaya' => 850000,
            'wajib_dp' => '1',
            'nominal_dp_diminta' => 200000,
            'persen_biaya_diagnosa' => 5,
            'lama_garansi_hari' => 30,
            'keterangan_garansi' => 'Garansi penggantian LCD & servis engsel',
        ];

        $response = $this->actingAs($this->admin)->post(route('struk.store'), $payload);

        $this->assertDatabaseHas('struk', [
            'id_pelanggan' => $this->pelanggan1->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Lenovo ThinkPad T480',
            'jenis_service' => 'berat',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 850000,
            'wajib_dp' => true,
            'nominal_dp_diminta' => 200000,
        ]);

        $struk = Struk::where('merek_tipe', 'Lenovo ThinkPad T480')->firstOrFail();
        $this->assertStringStartsWith('SRV-', $struk->kode_service);

        // Riwayat penugasan awal & riwayat aktivitas tercatat
        $this->assertDatabaseHas('penugasan_teknisi', [
            'id_struk' => $struk->id,
            'id_teknisi' => $this->teknisiSenior->id,
        ]);
        $this->assertDatabaseHas('riwayat_aktivitas', [
            'id_struk' => $struk->id,
            'aksi' => 'penerimaan_unit',
        ]);

        $response->assertRedirect(route('struk.cetak', $struk->id));
    }

    public function test_admin_dapat_membuat_struk_dengan_pelanggan_baru_on_the_fly(): void
    {
        $payload = [
            'tipe_pelanggan' => 'baru',
            'pelanggan_nama' => 'Joko Widodo',
            'pelanggan_username' => 'jokowi_service',
            'pelanggan_telepon' => '081299998888',
            'pelanggan_password' => 'pass12345',
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Xiaomi Redmi Note 10',
            'keluhan' => 'Bootloop setelah update software',
            'kondisi_fisik' => 'Mulus, tempered glass retak rambut',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 150000,
            'lama_garansi_hari' => 14,
        ];

        $response = $this->actingAs($this->admin)->post(route('struk.store'), $payload);

        // Akun baru dibuat dengan role pelanggan & wajib ganti password
        $this->assertDatabaseHas('akun', [
            'username' => 'jokowi_service',
            'role' => 'pelanggan',
            'id_jabatan' => 4,
            'wajib_ganti_password' => true,
        ]);

        $newCustomer = Akun::where('username', 'jokowi_service')->firstOrFail();

        $this->assertDatabaseHas('struk', [
            'id_pelanggan' => $newCustomer->id,
            'merek_tipe' => 'Xiaomi Redmi Note 10',
            'jenis_service' => 'ringan',
        ]);

        $response->assertSessionHas('temp_password', 'pass12345');
    }

    public function test_service_ringan_otomatis_membuat_persetujuan_otomatis(): void
    {
        $payload = [
            'tipe_pelanggan' => 'lama',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'printer',
            'merek_tipe' => 'Canon IP2770',
            'keluhan' => 'Blinking waste ink tank full',
            'kondisi_fisik' => 'Lengkap kabel power & USB',
            'jenis_service' => 'ringan',
            'perkiraan_biaya' => 75000,
            'lama_garansi_hari' => 7,
        ];

        $this->actingAs($this->admin)->post(route('struk.store'), $payload);

        $struk = Struk::where('merek_tipe', 'Canon IP2770')->firstOrFail();

        // Persetujuan otomatis tercatat (Bagian 4)
        $this->assertDatabaseHas('persetujuan', [
            'id_struk' => $struk->id,
            'versi' => 1,
            'cara' => 'otomatis',
            'keputusan' => 'setuju',
        ]);
    }

    public function test_scoping_daftar_struk_berdasarkan_role(): void
    {
        // Struk 1 milik pelanggan 1, ditugaskan ke teknisi junior
        $struk1 = Struk::create([
            'kode_service' => 'SRV-TEST-0001',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Samsung S21',
            'keluhan' => 'Ganti baterai',
            'kondisi_fisik' => 'Mulus',
            'jenis_service' => 'ringan',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 300000,
            'lama_garansi_hari' => 30,
        ]);

        // Struk 2 milik pelanggan 2, ditugaskan ke teknisi senior
        $struk2 = Struk::create([
            'kode_service' => 'SRV-TEST-0002',
            'id_pelanggan' => $this->pelanggan2->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiSenior->id,
            'kategori_barang' => 'laptop',
            'merek_tipe' => 'Asus ROG',
            'keluhan' => 'Mati total',
            'kondisi_fisik' => 'Ada goresan',
            'jenis_service' => 'berat',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 1200000,
            'lama_garansi_hari' => 30,
        ]);

        // 1. Admin melihat kedua struk
        $resAdmin = $this->actingAs($this->admin)->get(route('struk.index'));
        $resAdmin->assertSee('SRV-TEST-0001');
        $resAdmin->assertSee('SRV-TEST-0002');

        // 2. Teknisi Junior hanya melihat Struk 1
        $resJunior = $this->actingAs($this->teknisiJunior)->get(route('struk.index'));
        $resJunior->assertSee('SRV-TEST-0001');
        $resJunior->assertDontSee('SRV-TEST-0002');

        // 3. Pelanggan 1 hanya melihat Struk 1
        $resPelanggan1 = $this->actingAs($this->pelanggan1)->get(route('struk.index'));
        $resPelanggan1->assertSee('SRV-TEST-0001');
        $resPelanggan1->assertDontSee('SRV-TEST-0002');

        // 4. Pelanggan 2 hanya melihat Struk 2
        $resPelanggan2 = $this->actingAs($this->pelanggan2)->get(route('struk.index'));
        $resPelanggan2->assertDontSee('SRV-TEST-0001');
        $resPelanggan2->assertSee('SRV-TEST-0002');
    }

    public function test_idor_protection_pada_show_dan_cetak_struk(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-0003',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Oppo Reno',
            'keluhan' => 'Layar sentuh mati',
            'kondisi_fisik' => 'Lecet',
            'jenis_service' => 'ringan',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 250000,
            'lama_garansi_hari' => 14,
        ]);

        // Pemilik, teknisi penugasan, dan admin bisa melihat
        $this->actingAs($this->pelanggan1)->get(route('struk.show', $struk))->assertStatus(200);
        $this->actingAs($this->pelanggan1)->get(route('struk.cetak', $struk))->assertStatus(200);

        $this->actingAs($this->teknisiJunior)->get(route('struk.show', $struk))->assertStatus(200);
        $this->actingAs($this->teknisiJunior)->get(route('struk.cetak', $struk))->assertStatus(200);

        $this->actingAs($this->admin)->get(route('struk.show', $struk))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('struk.cetak', $struk))->assertStatus(200);

        // Pelanggan lain atau teknisi lain ditolak 403 (IDOR prevention)
        $this->actingAs($this->pelanggan2)->get(route('struk.show', $struk))->assertStatus(403);
        $this->actingAs($this->pelanggan2)->get(route('struk.cetak', $struk))->assertStatus(403);

        $this->actingAs($this->teknisiSenior)->get(route('struk.show', $struk))->assertStatus(403);
        $this->actingAs($this->teknisiSenior)->get(route('struk.cetak', $struk))->assertStatus(403);
    }

    public function test_k_hapus_struk_salah_input_berhasil_dan_tercatat_audit_log(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-HAPUS',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Salah Input Unit',
            'keluhan' => 'Salah input',
            'kondisi_fisik' => 'Salah input',
            'jenis_service' => 'berat',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 100000,
            'lama_garansi_hari' => 0,
        ]);

        // Non-admin ditolak
        $this->actingAs($this->teknisiJunior)->delete(route('struk.destroy', $struk), [
            'alasan' => 'Bukan admin yang hapus',
        ])->assertStatus(403);

        // Admin tanpa alasan ditolak validasi
        $this->actingAs($this->admin)->delete(route('struk.destroy', $struk), [
            'alasan' => '',
        ])->assertSessionHasErrors('alasan');

        // Admin berhasil menghapus dengan alasan
        $this->actingAs($this->admin)->delete(route('struk.destroy', $struk), [
            'alasan' => 'Salah memasukkan tipe barang dan pelanggan',
        ])->assertRedirect(route('struk.index'));

        // Konsumsi session flash agar tidak terbawa ke pengecekan selanjutnya
        session()->forget('success');

        // Terhapus secara soft delete
        $this->assertSoftDeleted('struk', [
            'id' => $struk->id,
            'id_admin_penghapus' => $this->admin->id,
            'alasan_hapus' => 'Salah memasukkan tipe barang dan pelanggan',
        ]);

        // Riwayat audit log riwayat_aktivitas
        $this->assertDatabaseHas('riwayat_aktivitas', [
            'id_struk' => $struk->id,
            'id_akun' => $this->admin->id,
            'aksi' => 'hapus_struk_salah_input',
        ]);

        // Tidak muncul di index normal pelanggan dan teknisi
        $this->actingAs($this->pelanggan1)->get(route('struk.index'))->assertDontSee('SRV-TEST-HAPUS');
        $this->actingAs($this->teknisiJunior)->get(route('struk.index'))->assertDontSee('SRV-TEST-HAPUS');

        // Muncul di halaman struk terhapus admin
        $this->actingAs($this->admin)->get(route('struk.terhapus'))
            ->assertStatus(200)
            ->assertSee('SRV-TEST-HAPUS')
            ->assertSee('Salah memasukkan tipe barang dan pelanggan');
    }

    public function test_k_hapus_struk_ditolak_jika_ada_aktivitas_atau_tahapan_berjalan(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-GAGAL-HAPUS',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Unit Aktif',
            'keluhan' => 'Ada diagnosa',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'berat',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 200000,
            'lama_garansi_hari' => 0,
        ]);

        // Kasus 1: Ditolak jika sudah ada diagnosa
        Diagnosa::create([
            'id_struk' => $struk->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'hasil_diagnosa' => 'IC power rusak total',
            'catatan_kondisi' => 'Short circuit di jalur VDD',
            'tanggal_diagnosa' => now(),
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\ReceiptService::class)->deleteReceipt($this->admin, $struk, 'Coba hapus');
    }

    public function test_k_hapus_struk_ditolak_jika_ada_pembayaran_atau_dp(): void
    {
        $struk = Struk::create([
            'kode_service' => 'SRV-TEST-GAGAL-HAPUS-DP',
            'id_pelanggan' => $this->pelanggan1->id,
            'id_admin' => $this->admin->id,
            'id_teknisi' => $this->teknisiJunior->id,
            'kategori_barang' => 'hp',
            'merek_tipe' => 'Unit Ada DP',
            'keluhan' => 'Ada DP',
            'kondisi_fisik' => 'Normal',
            'jenis_service' => 'berat',
            'tahapan' => 'penerimaan',
            'status_pengerjaan' => 'diproses',
            'perkiraan_biaya' => 200000,
            'lama_garansi_hari' => 0,
        ]);

        Pembayaran::create([
            'id_struk' => $struk->id,
            'jenis' => 'dp',
            'jumlah' => 50000,
            'metode' => 'tunai',
            'catatan' => 'Uang muka pengerjaan unit',
            'id_admin' => $this->admin->id,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\ReceiptService::class)->deleteReceipt($this->admin, $struk, 'Coba hapus dengan DP');
    }
}
