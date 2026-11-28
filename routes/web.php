<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\DiagnosaController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\SparepartController;
use App\Http\Controllers\StockIssueController;
use App\Http\Controllers\StrukController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Autentikasi Pengguna
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Area Terproteksi Autentikasi
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/ganti-password', [AuthController::class, 'showGantiPassword'])->name('password.ganti');
    Route::post('/ganti-password', [AuthController::class, 'updateGantiPassword'])->name('password.ganti.update');

    // Wajib ganti password memeriksa rute-rute di bawah ini
    Route::middleware('wajib_ganti_password')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Modul 3: Resource Controller CRUD Sparepart 7 method lengkap
        Route::resource('sparepart', SparepartController::class);
        Route::post('/sparepart/{sparepart}/stok', [SparepartController::class, 'penyesuaianStok'])->name('sparepart.stok');

        // Modul 3: Penerimaan Unit & Struk Service
        Route::get('/struk/{struk}/cetak', [StrukController::class, 'cetak'])->name('struk.cetak');
        Route::resource('struk', StrukController::class);

        // Tahap 5: Diagnosa, Persetujuan, DP, & Alur Workflow
        Route::get('/struk/{struk}/diagnosa', [DiagnosaController::class, 'create'])->name('diagnosa.create');
        Route::post('/struk/{struk}/diagnosa', [DiagnosaController::class, 'store'])->name('diagnosa.store');
        Route::get('/struk/{struk}/diagnosa-tambahan', [DiagnosaController::class, 'tambahanCreate'])->name('diagnosa.tambahan.create');
        Route::post('/struk/{struk}/diagnosa-tambahan', [DiagnosaController::class, 'tambahanStore'])->name('diagnosa.tambahan.store');

        Route::get('/struk/{struk}/persetujuan', [PersetujuanController::class, 'show'])->name('persetujuan.show');
        Route::post('/struk/{struk}/persetujuan', [PersetujuanController::class, 'store'])->name('persetujuan.store');

        Route::post('/struk/{struk}/pembayaran-dp', [PembayaranController::class, 'storeDp'])->name('pembayaran.dp.store');

        Route::post('/struk/{struk}/tahapan', [WorkflowController::class, 'ubahTahapan'])->name('workflow.tahapan');
        Route::post('/struk/{struk}/status', [WorkflowController::class, 'ubahStatus'])->name('workflow.status');
        Route::post('/struk/{struk}/kerumitan', [WorkflowController::class, 'tetapkanKerumitan'])->name('workflow.kerumitan');

        // Tahap 6: Pengeluaran Stok Sparepart & Laporan Kerusakan
        Route::post('/struk/{struk}/sparepart-diagnosa/{sparepartDiagnosa}/keluarkan', [StockIssueController::class, 'keluarkanDiagnosa'])->name('stok.diagnosa.keluarkan');
        Route::post('/struk/{struk}/sparepart-diagnosa/{sparepartDiagnosa}/kembalikan', [StockIssueController::class, 'kembalikanDiagnosa'])->name('stok.diagnosa.kembalikan');
        Route::post('/struk/{struk}/sparepart-luar-diagnosa/{penggunaan}/keluarkan', [StockIssueController::class, 'keluarkanLuarDiagnosa'])->name('stok.luar_diagnosa.keluarkan');
        Route::post('/struk/{struk}/sparepart-luar-diagnosa/{penggunaan}/kembalikan', [StockIssueController::class, 'kembalikanLuarDiagnosa'])->name('stok.luar_diagnosa.kembalikan');

        Route::get('/struk/{struk}/laporan-kerusakan/create', [DamageReportController::class, 'create'])->name('laporan.create');
        Route::post('/struk/{struk}/laporan-kerusakan', [DamageReportController::class, 'store'])->name('laporan.store');
        Route::get('/struk/{struk}/laporan-kerusakan/{laporan}', [DamageReportController::class, 'show'])->name('laporan.show');
        Route::put('/struk/{struk}/laporan-kerusakan/{laporan}/kategori', [DamageReportController::class, 'updateKategori'])->name('laporan.update_kategori');
        Route::delete('/struk/{struk}/laporan-kerusakan/{laporan}', [DamageReportController::class, 'destroy'])->name('laporan.destroy');

        // Tahap 7: Pelunasan, Potongan Tagihan, Penutupan Selesai & Manual, Koreksi
        Route::get('/struk/{struk}/pelunasan', [SettlementController::class, 'showPelunasan'])->name('struk.pelunasan');
        Route::post('/struk/{struk}/pelunasan', [SettlementController::class, 'bayarPelunasan'])->name('struk.pelunasan.bayar');
        Route::post('/struk/{struk}/kembalikan-kelebihan', [SettlementController::class, 'kembalikanKelebihan'])->name('struk.kembalikan_kelebihan');
        Route::post('/struk/{struk}/potongan-tagihan', [SettlementController::class, 'tambahPotongan'])->name('struk.potongan.tambah');
        Route::delete('/struk/{struk}/potongan-tagihan/{penyesuaian}', [SettlementController::class, 'batalkanPotongan'])->name('struk.potongan.batal');
        Route::post('/struk/{struk}/tutup-selesai', [SettlementController::class, 'tutupSelesai'])->name('struk.tutup_selesai');
        Route::get('/struk/{struk}/tutup-manual', [SettlementController::class, 'showTutupManual'])->name('struk.tutup_manual');
        Route::post('/struk/{struk}/tutup-manual', [SettlementController::class, 'tutupManual'])->name('struk.tutup_manual.post');
        Route::post('/struk/{struk}/koreksi-keuangan', [SettlementController::class, 'koreksiKeuangan'])->name('struk.koreksi_keuangan');

        // Modul 3 & Modul 6: Admin Only - Manajemen Akun & Pengaturan Sistem
        Route::middleware('role:admin')->group(function () {
            Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
            Route::get('/struk-terhapus', [StrukController::class, 'terhapus'])->name('struk.terhapus');
            Route::resource('akun', AkunController::class);

            // Master Data & Pengaturan
            Route::get('/master/kerumitan', [MasterDataController::class, 'kerumitanIndex'])->name('master.kerumitan');
            Route::put('/master/kerumitan/{tingkatKerumitan}', [MasterDataController::class, 'kerumitanUpdate'])->name('master.kerumitan.update');

            Route::get('/master/kategori-kerusakan', [MasterDataController::class, 'kategoriIndex'])->name('master.kategori');
            Route::put('/master/kategori-kerusakan/{kategoriKerusakan}', [MasterDataController::class, 'kategoriUpdate'])->name('master.kategori.update');

            Route::get('/master/pengaturan', [MasterDataController::class, 'pengaturanIndex'])->name('master.pengaturan');
            Route::put('/master/pengaturan', [MasterDataController::class, 'pengaturanUpdate'])->name('master.pengaturan.update');

            // Pembagian Jasa (Teknisi / Layanan split dari tabel persentase_pembagian_jasa)
            Route::get('/master/pembagian-jasa', [MasterDataController::class, 'pembagianJasaIndex'])->name('master.pembagian_jasa');
            Route::put('/master/pembagian-jasa', [MasterDataController::class, 'pembagianJasaUpdate'])->name('master.pembagian_jasa.update');
        });
    });
});
