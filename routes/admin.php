<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::view('/users', 'admin.users.index')->name('users.index');
    Route::view('/users/create', 'admin.users.create')->name('users.create');
    Route::get('/users/{user}', fn (int $user) => view('admin.users.show', ['userId' => $user]))->name('users.show');
    Route::get('/users/{user}/edit', fn (int $user) => view('admin.users.edit', ['userId' => $user]))->name('users.edit');

    Route::view('/stores', 'admin.stores.index')->name('stores.index');
    Route::view('/stores/create', 'admin.stores.create')->name('stores.create');
    Route::get('/stores/{store}', fn (int $store) => view('admin.stores.show', ['storeId' => $store]))->name('stores.show');
    Route::get('/stores/{store}/edit', fn (int $store) => view('admin.stores.edit', ['storeId' => $store]))->name('stores.edit');

    Route::view('/menus', 'admin.menus.index')->name('menus.index');
    Route::view('/menus/create', 'admin.menus.create')->name('menus.create');
    Route::get('/menus/{menu}/edit', fn (int $menu) => view('admin.menus.edit', ['menuId' => $menu]))->name('menus.edit');

    Route::view('/orders', 'admin.orders.index')->name('orders.index');

    Route::view('/vouchers', 'admin.vouchers.index')->name('vouchers.index');
    Route::view('/vouchers/create', 'admin.vouchers.create')->name('vouchers.create');
    Route::get('/vouchers/{voucher}/edit', fn (int $voucher) => view('admin.vouchers.edit', ['voucherId' => $voucher]))->name('vouchers.edit');
});
