<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Stock</h1>
    @if ($message) <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p> @endif

    <div class="grid gap-3 md:grid-cols-4">
        @foreach (['Buying value' => $totals['cost'], 'Selling value' => $totals['sell'], 'Likely profit' => $totals['sell'] - $totals['cost'], 'Expired (at cost)' => $totals['expired']] as $label => $value)
            <div class="rounded-xl bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="text-xl font-semibold text-brand">KES {{ number_format($value, 2) }}</p>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach (['levels' => 'Stock levels', 'low' => 'Low stock', 'batches' => 'Batches', 'expiring' => 'Expiry alerts'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" class="rounded-lg border border-brand px-3 py-1 {{ $tab === $key ? 'bg-brand text-white' : 'text-brand' }}">{{ $label }}</button>
        @endforeach
        @if ($tab === 'expiring')
            <select wire:model.live="days" class="rounded-lg border border-slate-300 bg-white px-3">
                <option value="30">30 days</option><option value="60">60 days</option><option value="90">90 days</option>
            </select>
        @endif
        <input wire:model.live.debounce.300ms="search" placeholder="Search product..." class="rounded-lg border border-slate-300 bg-white px-3 py-1">
    </div>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            @if (in_array($tab, ['levels', 'low']))
                <thead class="bg-brand text-white"><tr>
                    @foreach (['Product', 'Usable units', 'Reorder at', 'Buying value', 'Selling value', 'Status'] as $h) <th class="p-3">{{ $h }}</th> @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-t border-slate-100">
                            <td class="p-3">{{ $row['name'] }}</td>
                            <td class="p-3">{{ $row['units'] }} {{ $row['unit'] }}</td>
                            <td class="p-3">{{ $row['reorder'] }}</td>
                            <td class="p-3">{{ number_format($row['cost'], 2) }}</td>
                            <td class="p-3">{{ number_format($row['sell'], 2) }}</td>
                            <td class="p-3 {{ $row['units'] <= $row['reorder'] ? 'text-red-600' : 'text-green-700' }}">{{ $row['units'] == 0 ? 'Out of stock' : ($row['units'] <= $row['reorder'] ? 'Low' : 'OK') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3">Nothing to show.</td></tr>
                    @endforelse
                </tbody>
            @else
                <thead class="bg-brand text-white"><tr>
                    @foreach (['Product', 'Batch', 'Expires', 'Units', 'Buying value', ''] as $h) <th class="p-3">{{ $h }}</th> @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr wire:key="b-{{ $batch->id }}" class="border-t border-slate-100">
                            <td class="p-3">{{ $batch->product->name }}</td>
                            <td class="p-3">{{ $batch->batch_no ?? '-' }}</td>
                            <td class="p-3 {{ $batch->expires_on && $batch->expires_on->toDateString() < $today ? 'text-red-600' : '' }}">
                                {{ $batch->expires_on?->format('d M Y') ?? '-' }}
                                {{ $batch->expires_on && $batch->expires_on->toDateString() < $today ? '(expired)' : '' }}
                            </td>
                            <td class="p-3">{{ $batch->remaining }}</td>
                            <td class="p-3">{{ number_format($batch->remaining * $batch->unit_cost, 2) }}</td>
                            <td class="p-3"><button type="button" wire:click="adjust({{ $batch->id }})" class="rounded-lg border border-brand px-3 py-1 text-brand">Adjust</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3">Nothing to show.</td></tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>

    @if ($batchId)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-brand">Adjust stock</h2>
                @foreach ($errors->all() as $error) <p class="text-sm text-red-600">{{ $error }}</p> @endforeach
                <select wire:model="type" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach (\App\Models\StockMovement::TYPES as $key => $label)
                        @continue(in_array($key, ['received', 'count', 'sale', 'returned', 'sale_return', 'receipt_fix']))
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <input type="number" min="1" wire:model="quantity" placeholder="Number of units" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="reason" placeholder="Reason" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancel" class="px-3 underline">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>




