<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ tenant('name') }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-slate-100 text-slate-800">
@php
    $menu = array_filter([
        ['Dashboard','home',null,'dashboard'], ['Sales','shopping-cart','sales','sales'], ['Returns','arrow-uturn-left','settings','returns'],
        ['Patients','identification','dispensing','patients'], ['Dispensing','beaker','dispensing','dispensing'], ['Prescriptions','clipboard-document-check','dispensing','prescriptions'],
        ['Controlled drugs','lock-closed','dispensing','register'], ['Inventory','archive-box','inventory','inventory'], ['Products','tag','inventory','products'],
        ['Stock','clipboard-document-list','inventory','stock'], ['Movements','arrows-right-left','inventory','movements'], ['Stock count','scale','inventory','stock-count'],
        ['Purchases','truck','purchases','purchases'], ['Purchase orders','document-text','purchases','orders'], ['Supplier invoices','receipt-percent','purchases','invoices'],
        ['Suppliers','building-storefront','purchases','suppliers'], ['Customers','users','customers','customers'], ['Cash & Banking','banknotes','banking','banking'], ['M-Pesa shop','device-phone-mobile','banking','mpesa-shop'], ['Account totals','building-library','banking','account-totals'],
        ['Expenses','credit-card','reports','expenses'], ['VAT','calculator','reports','vat'], ['Reports','chart-bar','reports','reports'],
        ['Accounting','book-open','reports','accounting'], ['Statements','document-chart-bar','reports','statements'], ['Audit log','shield-check','settings','audit'], ['Settings','cog-6-tooth','settings','settings'],
    ], fn ($m) => \Illuminate\Support\Facades\Route::has($m[3]));
@endphp
<div class="flex h-screen" x-data="{ open: $persist(true), mobile: false }">
    <div x-show="mobile" @click="mobile = false" class="fixed inset-0 z-20 bg-black/40 md:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-30 flex flex-col bg-brand text-white transition-all md:static"
           :class="[open ? 'w-64' : 'w-64 md:w-20', mobile ? 'translate-x-0' : '-translate-x-full md:translate-x-0']">
        <div class="flex h-16 items-center px-6 text-xl font-bold">
            @if ($logo = \App\Models\PharmacyDetail::value('logo')) <img src="{{ $logo }}" alt="" class="mr-2 h-8 w-8 shrink-0 rounded bg-white object-contain"> @endif <span class="truncate" x-show="open || mobile">{{ tenant('name') }}</span>
            <span x-show="!open && !mobile">{{ substr(tenant('name'), 0, 1) }}</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3">
            @foreach ($menu as [$label, $icon, $permission, $route])
                @if (! $permission || auth()->user()->can($permission))
                    <a href="{{ $route ? route($route) : '#' }}" title="{{ $label }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-white/10 {{ $route && request()->routeIs($route) ? 'bg-white/15' : '' }}">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="h-6 w-6 shrink-0" />
                        <span x-show="open || mobile">{{ $label }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center gap-4 bg-white px-4 shadow-sm">
            <button type="button" aria-label="Toggle sidebar"
                    @click="window.innerWidth >= 768 ? open = !open : mobile = !mobile">
                <x-heroicon-o-bars-3 class="h-6 w-6 text-brand" />
            </button>

            <livewire:global-search />

            <div class="ml-auto flex items-center gap-4">
                <span class="hidden whitespace-nowrap text-sm lg:block">{{ now('Africa/Nairobi')->format('D, d M Y') }}</span>

                @can('inventory') <a href="{{ route('stock', ['tab' => 'expiring']) }}" aria-label="Alerts" class="relative"><x-heroicon-o-bell class="h-6 w-6 text-brand" />@if (\App\Models\Batch::alertCount() > 0)<span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-red-500"></span>@endif</a> @endcan

                <span class="hidden text-sm font-medium sm:block"><a href="{{ route('account') }}" class="underline">{{ auth()->user()->name }}</a></span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-brand underline">Logout</button>
                </form>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-6">{{ $slot }}</main>
    </div>
</div>
@livewireScripts
</body>
</html>









