<?php

use Illuminate\Support\Facades\Route;

Route::prefix('customer')->name('customer.')->group(function (): void {
    Route::view('/dashboard', 'customer.dashboard')->name('dashboard');
    Route::get('/warung/{slug}', fn (string $slug) => view('customer.warung.show', ['slug' => $slug]))->name('warung.show');

    Route::view('/checkout', 'customer.checkout.index')->name('checkout.index');
    Route::get('/checkout/success/{order_code}', fn (string $order_code) => view('customer.checkout.success', ['orderCode' => $order_code]))->name('checkout.success');

    Route::view('/orders', 'customer.orders.index')->name('orders.index');
});
