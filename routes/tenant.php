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
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
    Route::get('/whoami', fn () => [
    'logged_in' => auth()->check(),
    'email' => auth()->user()?->email,
    'session_keys' => array_keys(session()->all()),
]);

});