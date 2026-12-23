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
    // label, icon, permission, route name
    $menu = [
        ['Dashboard', 'home', null, 'dashboard'],
        ['Sales', 'shopping-cart', 'sales', null],
        ['Inventory', 'archive-box', 'inventory', 'inventory'],
        ['Products', 'tag', 'inventory', 'products'],
        ['Purchases', 'truck', 'purchases', 'purchases'],
        ['Suppliers', 'building-storefront', 'purchases', 'suppliers'],
        ['Customers', 'users', 'customers', null],
        ['Cash & Banking', 'banknotes', 'banking', null],
        ['Reports', 'chart-bar', 'reports', null],
        ['Settings', 'cog-6-tooth', 'settings', null],
    ];
@endphp
<div class="flex h-screen" x-data="{ open: $persist(true), mobile: false }">
    <div x-show="mobile" @click="mobile = false" class="fixed inset-0 z-20 bg-black/40 md:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-30 flex flex-col bg-brand text-white transition-all md:static"
           :class="[open ? 'w-64' : 'w-64 md:w-20', mobile ? 'translate-x-0' : '-translate-x-full md:translate-x-0']">
        <div class="flex h-16 items-center px-6 text-xl font-bold">
            <span class="truncate" x-show="open || mobile">{{ tenant('name') }}</span>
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

            <input type="search" placeholder="Search medicines, customers..."
                   class="w-full min-w-0 max-w-md rounded-lg border border-slate-300 px-4 py-2">

            <div class="ml-auto flex items-center gap-4">
                <span class="hidden whitespace-nowrap text-sm lg:block">{{ now('Africa/Nairobi')->format('D, d M Y') }}</span>

                <button type="button" aria-label="Alerts" class="relative">
                    <x-heroicon-o-bell class="h-6 w-6 text-brand" />
                    <span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-red-500"></span>
                </button>

                <span class="hidden text-sm font-medium sm:block">{{ auth()->user()->name }}</span>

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


