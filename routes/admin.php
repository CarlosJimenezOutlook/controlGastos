<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\Packages;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:super_admin')->get('login', Login::class)->name('login');

    Route::middleware('auth:super_admin')->group(function () {
        Route::get('dashboard', Dashboard::class)->name('dashboard');
        Route::get('packages', Packages::class)->name('packages');
    });
});
