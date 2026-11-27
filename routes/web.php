<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\SparepartController;
use App\Http\Controllers\StrukController;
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
