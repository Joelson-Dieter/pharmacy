<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Reports</h1>
    <div class="flex flex-wrap items-center gap-2">
        <input type="date" wire:model.live="from" class="rounded-lg border border-slate-300 bg-white p-2">
        <input type="date" wire:model.live="to" class="rounded-lg border border-slate-300 bg-white p-2">
        <button type="button" wire:click="export" class="rounded-lg bg-brand px-4 py-2 text-white">Export to Excel (CSV)</button>
    </div>
    <div class="grid gap-3 md:grid-cols-4">
        @foreach ($summary as $label => $value)
            <div class="rounded-xl bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="text-xl font-semibold {{ $value < 0 ? 'text-red-600' : 'text-brand' }}">KES {{ number_format($value, 2) }}</p>
            </div>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr><th class="p-3">Product (best sellers first)</th><th class="p-3">Units</th><th class="p-3">Sales</th><th class="p-3">Gross profit</th></tr></thead>
            <tbody>
                @forelse ($products as $r)
                    <tr class="border-t border-slate-100"><td class="p-3">{{ $r->name }}</td><td class="p-3">{{ $r->units }}</td><td class="p-3">{{ number_format($r->revenue, 2) }}</td><td class="p-3">{{ number_format($r->profit, 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="p-3">No sales in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="rounded-xl bg-white p-4 text-sm shadow-sm">
        <h2 class="font-semibold text-brand">Customer debts by age (as of today)</h2>
        @foreach ($ages as $label => $value) <p class="flex justify-between border-b border-slate-100 py-1"><span>{{ $label }}</span><span>KES {{ number_format($value, 2) }}</span></p> @endforeach
    </div>
</div>
