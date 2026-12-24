<div class="space-y-4">
    @include('partials.welcome')
    <div class="flex flex-wrap gap-2">
        @foreach (\App\Livewire\Dashboard::PERIODS as $key => $name)
            <button type="button" wire:click="$set('period', '{{ $key }}')" class="rounded-lg border border-brand px-4 py-1 {{ $period === $key ? 'bg-brand text-white' : 'bg-white text-brand' }}">{{ $name }}</button>
        @endforeach
    </div>

    <div class="grid gap-3 md:grid-cols-4">
        @foreach ($cards as $label => $value)
            <div class="rounded-xl border-l-4 border-brand bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="text-xl font-semibold text-brand">KES {{ number_format($value, 2) }}</p>
                <p class="mt-1 text-xs text-sky-700">{{ $notes[$label] ?? '' }}</p>
            </div>
        @endforeach
    </div>
    <div class="grid gap-3 md:grid-cols-2">
        <div class="rounded-xl bg-white p-4 text-sm shadow-sm">
            <h2 class="font-semibold text-brand">Low stock ({{ $low->count() }})</h2>
            @foreach ($low->take(10) as $p) <p class="border-b border-slate-100 py-1">{{ $p->name }}: {{ (int) $p->usable }} left</p> @endforeach
        </div>
        <div class="rounded-xl bg-white p-4 text-sm shadow-sm">
            <h2 class="font-semibold text-brand">Expired or expiring within 90 days ({{ $expiring->count() }})</h2>
            @foreach ($expiring->take(10) as $b) <p class="border-b border-slate-100 py-1">{{ $b->product->name }} {{ $b->batch_no }}: {{ $b->expires_on->format('d M Y') }} ({{ $b->remaining }} units)</p> @endforeach
        </div>
    </div>
</div>



