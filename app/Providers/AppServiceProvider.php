<?php
namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Stancl\Tenancy\Middleware\{InitializeTenancyByDomain, PreventAccessFromCentralDomains, ScopeSessions};

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        \App\Services\Audit::listen();
        \App\Models\Sale::saving(fn ($s) => $s->isDirty('cash') && (float) $s->cash != 0 ? \App\Services\Audit::requireShift('tendered') : null);
        \App\Models\Repayment::creating(fn ($r) => $r->method === 'cash' ? \App\Services\Audit::requireShift('amount') : null);

        Livewire::setUpdateRoute(fn ($handle, $path) => Route::post($path, $handle)->middleware([
            'web', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, ScopeSessions::class,
            'auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\CheckSubscription::class,
        ]));
    }
}

