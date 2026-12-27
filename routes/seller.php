<?php

use Illuminate\Support\Facades\Route;

Route::prefix('seller')->name('seller.')->group(function (): void {
    Route::view('/dashboard', 'seller.dashboard.index')->name('dashboard');

    Route::view('/menus', 'seller.menus.index')->name('menus.index');
    Route::view('/menus/create', 'seller.menus.create')->name('menus.create');
    Route::get('/menus/{menu}/edit', fn (int $menu) => view('seller.menus.edit', ['menuId' => $menu]))->name('menus.edit');

    Route::view('/orders', 'seller.orders.index')->name('orders.index');
    Route::get('/orders/{order}', fn (int $order) => view('seller.orders.show', ['orderId' => $order]))->name('orders.show');

    Route::view('/analytics', 'seller.analytics.index')->name('analytics.index');
    Route::view('/analytics/kitchen', 'seller.analytics.kitchen')->name('analytics.kitchen');
    Route::view('/analytics/optimization', 'seller.analytics.optimization')->name('analytics.optimization');

    Route::view('/reviews', 'seller.reviews.index')->name('reviews.index');
    Route::view('/settings', 'seller.settings.index')->name('settings.index');
    Route::view('/help', 'seller.help.index')->name('help');
});
