<?php

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\{InitializeTenancyByDomain, PreventAccessFromCentralDomains, ScopeSessions};

Route::middleware(['web', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, ScopeSessions::class, \App\Http\Middleware\CheckSubscription::class])->group(function () {
    $auth = \App\Http\Controllers\AuthController::class;
    $signedIn = class_exists(\App\Http\Middleware\EnsureActive::class) ? ['auth', \App\Http\Middleware\EnsureActive::class] : ['auth'];

    if (class_exists(\App\Http\Controllers\MpesaController::class)) {
        Route::post('/mpesa/callback/{token}', [\App\Http\Controllers\MpesaController::class, 'callback'])
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
    }

    Route::middleware('guest')->group(function () use ($auth) {
        Route::view('/login', 'auth.login')->name('login');
        Route::post('/login', [$auth, 'login'])->middleware('throttle:20,1');
    });

    Route::middleware($signedIn)->group(function () use ($auth) {
        Route::post('/logout', [$auth, 'logout'])->name('logout');

        // address, component, permission
        foreach ([
            ['dashboard', 'Dashboard', null], ['sales', 'Sales', 'sales'], ['returns', 'Returns', 'settings'],
            ['patients', 'Patients', 'dispensing'], ['dispensing', 'Dispensing', 'dispensing'], ['prescriptions', 'Prescriptions', 'dispensing'],
            ['register', 'ControlledRegister', 'dispensing'], ['inventory', 'Medicines', 'inventory'], ['products', 'Products', 'inventory'],
            ['stock', 'Stock', 'inventory'], ['movements', 'Movements', 'inventory'], ['stock-count', 'StockCount', 'inventory'],
            ['purchases', 'Purchases', 'purchases'], ['orders', 'PurchaseOrders', 'purchases'], ['invoices', 'SupplierInvoices', 'purchases'],
            ['suppliers', 'Suppliers', 'purchases'], ['customers', 'Customers', 'customers'], ['banking', 'Banking', 'banking'], ['mpesa-shop', 'MpesaShop', 'banking'], ['account-totals', 'AccountTotals', 'banking'],
            ['expenses', 'Expenses', 'reports'], ['vat', 'Vat', 'reports'], ['reports', 'Reports', 'reports'],
            ['accounting', 'Accounting', 'reports'], ['statements', 'Statements', 'reports'], ['audit', 'AuditTrail', 'settings'], ['settings', 'Settings', 'settings'], ['account', 'Account', null],
        ] as [$name, $component, $can]) {
            $class = "App\\Livewire\\$component";
            if (! class_exists($class)) continue;
            $route = Route::get($name === 'dashboard' ? '/' : "/$name", $class)->name($name);
            if ($can) $route->middleware("can:$can");
        }

        Route::get('/receipt/{sale}', fn (\App\Models\Sale $sale) => view('receipt', compact('sale')))->middleware('can:sales')->name('receipt');
        Route::get('/statement/{customer}', fn (\App\Models\Customer $customer) => view('statement', compact('customer')))->middleware('can:customers')->name('statement');
        Route::get('/orders/{order}/print', fn (\App\Models\PurchaseOrder $order) => view('order-print', compact('order')))->middleware('can:purchases')->name('order-print');

        Route::middleware('can:dispensing')->group(function () {
            Route::get('/prescriptions/{rx}/labels', fn (\App\Models\Prescription $rx) => view('labels', compact('rx')))->name('labels');
            Route::get('/register/print', fn () => view('register-print', [
                'product' => \App\Models\Product::findOrFail(request('product')), 'from' => request('from'), 'to' => request('to'),
                'entries' => \App\Services\Register::entries(request('product'), request('from'), request('to')),
            ]))->name('register-print');
            Route::get('/dispensing/{sale}/labels', function (\App\Models\Sale $sale) {
                $rx = \App\Models\Prescription::with('items.product')->findOrFail($sale->prescription_id);
                $given = $sale->items()->get()->groupBy('product_id')->map->sum('quantity');
                $rx->setRelation('items', $rx->items->filter(fn ($i) => $given->has($i->product_id))->each(fn ($i) => $i->quantity = $given[$i->product_id]));
                return view('labels', compact('rx'));
            })->name('dispense-labels');
        });

        Route::middleware('can:settings')->group(function () {
            foreach (['profile' => \App\Http\Controllers\ProfileController::class, 'mpesa' => \App\Http\Controllers\MpesaController::class] as $name => $class) {
                if (! class_exists($class)) continue;
                Route::get("/$name", [$class, 'edit'])->name($name);
                Route::post("/$name", [$class, 'update']);
            }
        });
    });
});





