<?php

use App\Http\Controllers\DapurController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MidtransController;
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
    // Profil dasar: semua role yang sudah login.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Layar Dapur: admin, kasir, dapur.
    Route::middleware('role:admin,kasir,dapur')->group(function () {
        Route::get('/dapur', [DapurController::class, 'index'])->name('dapur.index');
        Route::get('/dapur/data', [DapurController::class, 'data'])->name('dapur.data');
        Route::patch('/dapur/{transaction}/status', [DapurController::class, 'updateStatus'])->name('dapur.updateStatus');
    });

    // Operasional kasir: admin & kasir.
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/dashboard', [DasborController::class, 'index'])->name('dashboard');

        Route::get('/kasir', [KasirController::class, 'index'])->name('pos.index');
        Route::post('/kasir', [KasirController::class, 'store'])->name('pos.store');
        Route::post('/kasir/upload-qris', [KasirController::class, 'uploadQris'])->name('pos.uploadQris');
        Route::post('/kasir/payment-mode', [KasirController::class, 'updatePaymentMode'])->name('pos.paymentMode');
        Route::post('/kasir/midtrans/create', [MidtransController::class, 'create'])->name('pos.midtrans.create');
        Route::get('/kasir/midtrans/{payment}/status', [MidtransController::class, 'status'])->name('pos.midtrans.status');

        Route::get('/riwayat-transaksi', [TransaksiController::class, 'index'])->name('transactions.index');
        Route::get('/riwayat-transaksi/{transaction}', [TransaksiController::class, 'show'])->name('transactions.show');

        // Shift kasir / tutup kas.
        Route::get('/shift', [\App\Http\Controllers\ShiftController::class, 'index'])->name('shift.index');
        Route::post('/shift/open', [\App\Http\Controllers\ShiftController::class, 'open'])->name('shift.open');
        Route::post('/shift/{shift}/close', [\App\Http\Controllers\ShiftController::class, 'close'])->name('shift.close');
    });

    // Pengaturan toko: admin saja.
    Route::middleware('role:admin')->group(function () {
        Route::get('/produk-kategori', [MenuController::class, 'index'])->name('products.index');
        Route::post('/produk-kategori', [MenuController::class, 'store'])->name('products.store');
        Route::put('/produk-kategori/{product}', [MenuController::class, 'update'])->name('products.update');
        Route::delete('/produk-kategori/{product}', [MenuController::class, 'destroy'])->name('products.destroy');
        Route::post('/kategori', [MenuController::class, 'storeCategory'])->name('categories.store');
        Route::delete('/kategori/{category}', [MenuController::class, 'destroyCategory'])->name('categories.destroy');

        Route::post('/profile/qris', [ProfileController::class, 'uploadQris'])->name('profile.upload-qris');
        Route::patch('/profile/settings', [ProfileController::class, 'updateSettings'])->name('profile.settings.update');
        Route::post('/profile/settings/reset', [ProfileController::class, 'resetSettings'])->name('profile.settings.reset');
        Route::patch('/profile/payment-mode', [ProfileController::class, 'updatePaymentMode'])->name('profile.paymentMode.update');
    });
});

// Webhook Midtrans (tanpa login, diverifikasi lewat signature_key).
Route::post('/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('midtrans.notification');

require __DIR__.'/auth.php';