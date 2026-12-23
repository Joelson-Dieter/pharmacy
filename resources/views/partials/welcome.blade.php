@php
    $hour = (int) now('Africa/Nairobi')->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $logo = \App\Models\PharmacyDetail::value('logo');
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-linear-to-r from-brand to-sky-700 p-6 text-white shadow-lg">
    <div class="flex items-center gap-4">
        @if ($logo)
            <img src="{{ $logo }}" alt="" class="h-16 w-16 rounded-xl bg-white object-contain p-1">
        @endif
        <div>
            <p class="text-sm text-white/80">{{ $greeting }},</p>
            <h1 class="text-2xl font-bold">{{ auth()->user()->name }}</h1>
            <p class="text-sm text-white/80">Welcome to {{ tenant('name') }}</p>
        </div>
    </div>

    <div wire:ignore class="text-right"
         x-data="{
            time: '', date: '', timer: null,
            tick() {
                const now = new Date();
                const zone = 'Africa/Nairobi';
                this.time = now.toLocaleTimeString('en-KE', { timeZone: zone });
                this.date = now.toLocaleDateString('en-KE', { timeZone: zone, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            },
            init() { this.tick(); this.timer = setInterval(() => this.tick(), 1000); },
            destroy() { clearInterval(this.timer); }
         }">
        <p class="text-4xl font-bold tabular-nums" x-text="time"></p>
        <p class="text-sm text-white/80" x-text="date"></p>
    </div>
</div>
