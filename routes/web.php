<?php

use App\Http\Controllers\AdminController as A;
use App\Http\Middleware\AdminGuard;
use Illuminate\Support\Facades\Route;

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function () {
        Route::redirect('/', '/admin');
        Route::middleware(AdminGuard::class)->prefix('admin')->group(function () {
            Route::view('/login', 'admin.login');
            Route::post('/login', [A::class, 'login'])->middleware('throttle:5,1');
            Route::post('/logout', [A::class, 'logout']);
            Route::get('/', [A::class, 'index']);
            Route::post('/clients', [A::class, 'store']);
            Route::get('/clients/{id}', [A::class, 'show']);
            Route::post('/clients/{id}', [A::class, 'update']);
            Route::post('/clients/{id}/status', [A::class, 'status']);
            Route::post('/clients/{id}/payments', [A::class, 'payment']);
            Route::post('/clients/{id}/owner', [A::class, 'owner']);
        });
    });
}
