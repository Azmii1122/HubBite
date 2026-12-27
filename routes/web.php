<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'customer.dashboard')->name('home');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/profile', 'profile.edit')->name('profile.edit');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/seller.php';
require __DIR__.'/customer.php';
