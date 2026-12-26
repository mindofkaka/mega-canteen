<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('menus', 'pages::menus')->name('menus');
    Route::livewire('checkout', 'pages::checkout')->name('checkout');
    Route::livewire('orders', 'pages::orders')->name('orders');
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::livewire('users', 'pages::admin.users')->name('users');
        Route::livewire('menus', 'pages::admin.menus')->name('menus');
        Route::livewire('orders', 'pages::admin.orders')->name('orders');
    });

require __DIR__.'/settings.php';
