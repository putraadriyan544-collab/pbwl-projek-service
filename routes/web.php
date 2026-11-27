<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosaController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\SparepartController;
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

        // Modul 3 & Modul 6: Admin Only - Manajemen Akun & Pengaturan Sistem
        Route::middleware('role:admin')->group(function () {
            Route::get('/struk-terhapus', [StrukController::class, 'terhapus'])->name('struk.terhapus');
            Route::resource('akun', AkunController::class);

            // Master Data & Pengaturan
            Route::get('/master/kerumitan', [MasterDataController::class, 'kerumitanIndex'])->name('master.kerumitan');
            Route::put('/master/kerumitan/{tingkatKerumitan}', [MasterDataController::class, 'kerumitanUpdate'])->name('master.kerumitan.update');

            Route::get('/master/kategori-kerusakan', [MasterDataController::class, 'kategoriIndex'])->name('master.kategori');
            Route::put('/master/kategori-kerusakan/{kategoriKerusakan}', [MasterDataController::class, 'kategoriUpdate'])->name('master.kategori.update');

            Route::get('/master/pengaturan', [MasterDataController::class, 'pengaturanIndex'])->name('master.pengaturan');
            Route::put('/master/pengaturan', [MasterDataController::class, 'pengaturanUpdate'])->name('master.pengaturan.update');
        });
    });
});
