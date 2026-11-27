<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\KategoriKerusakan;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Sparepart;
use App\Models\TingkatKerumitan;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Tahap3MasterStokSparepartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_crud_sparepart_7_methods_modul_3(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();

        // 1. Index
        $response = $this->actingAs($admin)->get('/sparepart');
        $response->assertStatus(200);
        $response->assertSee('LCD Samsung A20');

        // 2. Create
        $response = $this->actingAs($admin)->get('/sparepart/create');
        $response->assertStatus(200);

        // 3. Store (dengan stok awal via mutasi)
        $storeResponse = $this->actingAs($admin)->post('/sparepart', [
            'nama_sparepart' => 'Keyboard Lenovo Thinkpad T480',
            'harga_beli' => 180000,
            'harga_jual' => 250000,
            'stok_awal' => 3,
            'alasan_stok_awal' => 'Stok awal pembelian supplier',
        ]);

        $newSparepart = Sparepart::where('nama_sparepart', 'Keyboard Lenovo Thinkpad T480')->firstOrFail();
        $storeResponse->assertRedirect(route('sparepart.show', $newSparepart));
        $this->assertSame(3, $newSparepart->stok);

        // Verifikasi mutasi stok awal dibuat
        $this->assertDatabaseHas('mutasi_stok', [
            'id_sparepart' => $newSparepart->id,
            'jumlah' => 3,
            'jenis' => 'barang_masuk',
            'alasan' => 'Stok awal pembelian supplier',
        ]);

        // 4. Show
        $showResponse = $this->actingAs($admin)->get("/sparepart/{$newSparepart->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Keyboard Lenovo Thinkpad T480');

        // 5. Edit
        $editResponse = $this->actingAs($admin)->get("/sparepart/{$newSparepart->id}/edit");
        $editResponse->assertStatus(200);

        // 6. Update (Form edit dilarang mengubah stok - Modul 3 & Bagian 13B)
        $updateResponse = $this->actingAs($admin)->put("/sparepart/{$newSparepart->id}", [
            'nama_sparepart' => 'Keyboard Lenovo Thinkpad T480 Backlight',
            'harga_beli' => 200000,
            'harga_jual' => 280000,
            'stok' => 999, // Field sensitif yang disisipkan tidak boleh mengubah stok!
        ]);

        $updateResponse->assertRedirect(route('sparepart.show', $newSparepart));
        $newSparepart->refresh();
        $this->assertSame('Keyboard Lenovo Thinkpad T480 Backlight', $newSparepart->nama_sparepart);
        $this->assertSame(200000, $newSparepart->harga_beli);
        $this->assertSame(280000, $newSparepart->harga_jual);
        $this->assertSame(3, $newSparepart->stok); // Stok tetap 3!

        // 7. Destroy (karena punya mutasi dan stok > 0, harus dinonaktifkan bukan di-hard delete)
        $destroyResponse = $this->actingAs($admin)->delete("/sparepart/{$newSparepart->id}");
        $destroyResponse->assertRedirect(route('sparepart.index'));
        $this->assertFalse($newSparepart->fresh()->aktif);
        $this->assertDatabaseHas('sparepart', ['id' => $newSparepart->id]); // Tidak terhapus permanen
    }

    public function test_hard_delete_only_allowed_when_zero_stock_and_no_relations(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();

        // Buat sparepart tanpa mutasi dan stok 0
        $spClean = Sparepart::create([
            'nama_sparepart' => 'Baut Laptop Khusus',
            'harga_beli' => 1000,
            'harga_jual' => 5000,
            'stok' => 0,
            'aktif' => true,
        ]);

        $response = $this->actingAs($admin)->delete("/sparepart/{$spClean->id}");
        $response->assertRedirect(route('sparepart.index'));

        // Harus hard deleted
        $this->assertDatabaseMissing('sparepart', ['id' => $spClean->id]);
    }

    public function test_stock_service_mutasi_and_row_lock(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();
        $sp = Sparepart::where('nama_sparepart', 'LCD Samsung A20')->first();
        $stokAwal = $sp->stok; // 4

        $stockService = app(StockService::class);

        // Tambah stok
        $stockService->tambahStok($sp->id, 5, 'Restock grosir', $admin->id);
        $this->assertSame($stokAwal + 5, $sp->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'id_sparepart' => $sp->id,
            'jumlah' => 5,
            'jenis' => 'barang_masuk',
        ]);

        // Penyesuaian stok opname
        $stockService->penyesuaianStok($sp->id, 7, 'Hasil stok opname fisik', $admin->id);
        $this->assertSame(7, $sp->fresh()->stok);

        // Penyesuaian ke nilai minus harus ditolak
        $this->expectException(ValidationException::class);
        $stockService->penyesuaianStok($sp->id, -1, 'Salah input minus', $admin->id);
    }

    public function test_teknisi_cannot_see_harga_beli(): void
    {
        $teknisi = Akun::where('username', 'senior@service.test')->first();

        // Teknisi boleh melihat daftar sparepart
        $response = $this->actingAs($teknisi)->get('/sparepart');
        $response->assertStatus(200);

        // Teknisi TIDAK boleh melihat teks Harga Beli (Modal Toko)
        $response->assertDontSee('Harga Beli (Modal Toko)');

        // Teknisi dilarang membuat sparepart baru
        $this->actingAs($teknisi)->get('/sparepart/create')->assertStatus(403);
    }

    public function test_master_tingkat_kerumitan_and_kategori_kerusakan(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();

        // Update kerumitan Ringan
        $ringan = TingkatKerumitan::find(1);
        $response = $this->actingAs($admin)->put(route('master.kerumitan.update', $ringan), [
            'tarif' => 40000,
            'persentase_jasa' => 25,
        ]);
        $response->assertRedirect(route('master.kerumitan'));
        $this->assertSame(40000, $ringan->fresh()->tarif);
        $this->assertSame(25, $ringan->fresh()->persentase_jasa);

        // Update kategori kerusakan
        $ku = KategoriKerusakan::where('kode', 'KU')->first();
        $responseKat = $this->actingAs($admin)->put(route('master.kategori.update', $ku), [
            'label' => 'Kondisi Unit Berisiko Tinggi',
            'deskripsi' => 'Unit memiliki risiko bawaan tinggi sebelum dikerjakan.',
        ]);
        $responseKat->assertRedirect(route('master.kategori'));
        $this->assertSame('Kondisi Unit Berisiko Tinggi', $ku->fresh()->label);
    }

    public function test_pengaturan_validation_total_persentase_must_be_100(): void
    {
        $admin = Akun::where('username', 'owner@service.test')->first();

        // Pembagian yang jumlahnya bukan 100% harus ditolak
        $response = $this->actingAs($admin)->put(route('master.pengaturan.update'), [
            'persen_biaya_diagnosa' => 3,
            'diagnosa_bagian_teknisi' => 60,
            'diagnosa_bagian_toko' => 30, // Total 90% -> Ditolak
            'jasa_bagian_teknisi' => 70,
            'jasa_bagian_toko' => 30,
        ]);

        $response->assertSessionHasErrors('diagnosa_bagian_teknisi');

        // Pembagian valid 100% berhasil
        $validResponse = $this->actingAs($admin)->put(route('master.pengaturan.update'), [
            'persen_biaya_diagnosa' => 5,
            'diagnosa_bagian_teknisi' => 60,
            'diagnosa_bagian_toko' => 40,
            'jasa_bagian_teknisi' => 65,
            'jasa_bagian_toko' => 35,
            'ketentuan_pengambilan' => 'Harap unit diambil maksimal 7 hari kerja.',
        ]);

        $validResponse->assertRedirect(route('master.pengaturan'));
        $pengaturan = Pengaturan::first();
        $this->assertSame(5, $pengaturan->persen_biaya_diagnosa);
        $this->assertSame(60, $pengaturan->diagnosa_bagian_teknisi);
        $this->assertSame(40, $pengaturan->diagnosa_bagian_toko);
        $this->assertSame(65, $pengaturan->jasa_bagian_teknisi);
        $this->assertSame(35, $pengaturan->jasa_bagian_toko);
    }
}
