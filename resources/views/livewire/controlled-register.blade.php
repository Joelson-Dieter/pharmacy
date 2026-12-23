<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Controlled drugs register</h1>
    <div class="flex flex-wrap items-center gap-2">
        <select wire:model.live="product_id" class="rounded-lg border border-slate-300 bg-white p-2">
            <option value="">Choose a controlled product</option>
            @foreach ($products as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach
        </select>
        <input type="date" wire:model.live="from" class="rounded-lg border border-slate-300 bg-white p-2">
        <input type="date" wire:model.live="to" class="rounded-lg border border-slate-300 bg-white p-2">
        @if ($product_id) <a href="{{ route('register-print', ['product' => $product_id, 'from' => $from, 'to' => $to]) }}" target="_blank" class="text-brand underline">Print</a> @endif
    </div>
    <div class="overflow-x-auto rounded-xl bg-white p-3 text-sm">@include('partials.register-table', ['buttons' => true])</div>

    @can('settings')
        <div class="rounded-xl bg-white p-4 text-sm">
            <h2 class="font-semibold text-brand">Mark controlled medicines</h2>
            <input wire:model.live.debounce.300ms="search" placeholder="Search medicine..." class="rounded-lg border border-slate-300 p-2">
            @foreach ($medicines as $m)
                <label wire:key="m-{{ $m->id }}" class="block py-1"><input type="checkbox" wire:click="toggle({{ $m->id }})" @checked($m->is_controlled)> {{ $m->generic_name }} {{ $m->strength }} ({{ $m->dosage_form }})</label>
            @endforeach
        </div>
    @endcan
</div>
