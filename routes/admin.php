<?php

use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('users', UserController::class);
    Route::resource('stores', StoreController::class);

    Route::patch('menus/{menu}/toggle', [MenuController::class, 'toggleAvailability'])->name('menus.toggle');
    Route::resource('menus', MenuController::class)->except(['show']);

    Route::resource('orders', OrderController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::post('vouchers/generate-code', [VoucherController::class, 'generateCode'])->name('vouchers.generate-code');
    Route::patch('vouchers/{voucher}/toggle', [VoucherController::class, 'toggle'])->name('vouchers.toggle');
    Route::resource('vouchers', VoucherController::class)->except(['show']);
});
