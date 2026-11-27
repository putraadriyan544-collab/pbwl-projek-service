<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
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

        // Modul 3 & Modul 6: Admin Only - Manajemen Akun
        Route::middleware('role:admin')->group(function () {
            Route::resource('akun', AkunController::class);
        });
    });
});
