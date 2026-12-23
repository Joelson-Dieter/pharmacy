<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Middleware\ScopeSessions;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    ScopeSessions::class,
])->group(function () {

    Route::middleware('guest')->group(function () {
        Route::view('/login', 'auth.login')->name('login');
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth')->group(function () {
        Route::view('/', 'dashboard')->name('dashboard');
        Route::get('/inventory', \App\Livewire\Medicines::class)->middleware('can:inventory')->name('inventory');
        Route::get('/products', \App\Livewire\Products::class)->middleware('can:inventory')->name('products');
        Route::get('/purchases', \App\Livewire\Purchases::class)->middleware('can:purchases')->name('purchases');
        Route::get('/suppliers', \App\Livewire\Suppliers::class)->middleware('can:purchases')->name('suppliers');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });

});

