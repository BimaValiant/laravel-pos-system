<?php

use App\Http\Controllers\DasborController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    // 1. Dasbor
    Route::get('/dashboard', [DasborController::class, 'index'])->name('dashboard');

    // 2. Transaksi Kasir POS
    Route::get('/kasir', [KasirController::class, 'index'])->name('pos.index');
    Route::post('/kasir', [KasirController::class, 'store'])->name('pos.store');

    // 3. Menu & Kategori
    Route::get('/produk-kategori', [MenuController::class, 'index'])->name('products.index');
    Route::post('/produk-kategori', [MenuController::class, 'store'])->name('products.store');
    Route::put('/produk-kategori/{product}', [MenuController::class, 'update'])->name('products.update');
    Route::delete('/produk-kategori/{product}', [MenuController::class, 'destroy'])->name('products.destroy');
    Route::post('/kategori', [MenuController::class, 'storeCategory'])->name('categories.store');
    Route::delete('/kategori/{category}', [MenuController::class, 'destroyCategory'])->name('categories.destroy');

    // 4. Riwayat Transaksi
    Route::get('/riwayat-transaksi', [TransaksiController::class, 'index'])->name('transactions.index');
    Route::get('/riwayat-transaksi/{transaction}', [TransaksiController::class, 'show'])->name('transactions.show');

    // Route Profile Bawaan Breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';