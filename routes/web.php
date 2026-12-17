<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// UI-01 Login (Publik)
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login', [AuthController::class, 'showLogin']);
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute terautentikasi sesuai hak akses peran (AB-01, KNF-03)
Route::middleware(['auth', 'role'])->group(function (): void {
    // UI-02 Beranda / Daftar Pesanan & Status (Waiter, Kasir, Owner)
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::patch('/pesanan/{pesanan}/status', [PesananController::class, 'updateStatus'])->name('pesanan.status');

    // UI-04 Ubah Pesanan (Waiter, Kasir, Owner)
    Route::get('/pesanan/{pesanan}/ubah', [PesananController::class, 'edit'])->name('pesanan.edit');
    Route::put('/pesanan/{pesanan}', [PesananController::class, 'update'])->name('pesanan.update');

    // Pencarian menu JSON untuk respon < 3 detik (KF-03, KNF-02)
    Route::get('/api/menu', [MenuController::class, 'searchJson'])->name('api.menu.search');

    // UI-03 Form Pesanan Baru (Waiter, Owner)
    Route::middleware('role:waiter,owner')->group(function (): void {
        Route::get('/pesanan/baru', [PesananController::class, 'create'])->name('pesanan.create');
        Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
    });

    // UI-05 Pembayaran & Struk + UI-06 Riwayat Transaksi (Kasir, Owner)
    Route::middleware('role:kasir,owner')->group(function (): void {
        Route::get('/pembayaran', [TransaksiController::class, 'pembayaranIndex'])->name('pembayaran.index');
        Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
        Route::get('/transaksi/{transaksi}/struk', [TransaksiController::class, 'struk'])->name('transaksi.struk');
        Route::get('/riwayat', [TransaksiController::class, 'riwayat'])->name('riwayat.index');
        Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');
    });

    // Fitur Khusus Owner (AB-07, AB-08, AB-09, KF-02, KF-11, KF-12)
    Route::middleware('role:owner')->group(function (): void {
        // Koreksi transaksi (AB-07)
        Route::patch('/transaksi/{transaksi}/koreksi', [TransaksiController::class, 'koreksi'])->name('transaksi.koreksi');

        // UI-08 Kelola Menu
        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menu.update');
        Route::patch('/menu/{menu}/toggle', [MenuController::class, 'toggleStatus'])->name('menu.toggle');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menu.destroy');

        // UI-07 Rekap Penjualan
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');

        // UI-09 Kelola Pengguna
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('/pengguna/{pengguna}/toggle', [PenggunaController::class, 'toggleStatus'])->name('pengguna.toggle');
    });
});
