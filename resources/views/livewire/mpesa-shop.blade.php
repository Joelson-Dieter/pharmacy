<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">M-Pesa shop</h1>
    <p class="text-sm text-amber-700">Separate from pharmacy sales and accounts.</p>
    @if ($message) <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p> @endif
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
    @php $box = 'w-full rounded-lg border border-slate-300 bg-white p-2'; @endphp

    @can('settings') <livewire:store-balance /> @endcan
    @if ($moved) <p class="text-sm text-sky-700">Moved from store since last count: KES {{ number_format($moved, 2) }} (already included)</p> @endif

    <form wire:submit="save" class="grid gap-4 md:grid-cols-2">
        <div class="space-y-1 rounded-xl bg-white p-4 text-sm">
            @foreach (\App\Livewire\MpesaShop::UNITS as $u)
                <div class="flex items-center gap-3">
                    <span class="w-24">{{ $u >= 50 ? 'Notes' : 'Coins' }} {{ $u }}</span>
                    <input type="number" min="0" wire:model.live.debounce.400ms="qty.{{ $u }}" placeholder="How many" class="w-28 rounded-lg border border-slate-300 p-1">
                    <span class="flex-1 text-right">{{ number_format($u * max(0, (int) ($qty[$u] ?? 0))) }}</span>
                </div>
            @endforeach
            <p class="border-t pt-2 text-right font-bold">Cash: KES {{ number_format($cash, 2) }}</p>
        </div>
        <div class="space-y-2 rounded-xl bg-white p-4">
            <label class="block text-sm">M-Pesa float balance <input type="number" step="0.01" wire:model.live.debounce.400ms="float_amount" class="{{ $box }}"></label>
            <label class="block text-sm">Money added since last count <input type="number" step="0.01" wire:model.live.debounce.400ms="added" class="{{ $box }}"></label>
            <label class="block text-sm">Money taken out since last count <input type="number" step="0.01" wire:model.live.debounce.400ms="removed" class="{{ $box }}"></label>
            <input wire:model="note" placeholder="Note" class="{{ $box }}">
            <p class="text-xl font-bold text-brand">Total: KES {{ number_format($total, 2) }}</p>
            @if ($expected !== null)
                <p>Expected: KES {{ number_format($expected, 2) }}</p>
                <p class="font-bold {{ $difference < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $difference < 0 ? 'Short' : ($difference > 0 ? 'Excess' : 'Balanced') }} {{ $difference ? number_format(abs($difference), 2) : '' }}</p>
            @else
                <p class="text-sm">This first count sets the starting amount.</p>
            @endif
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save count</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl bg-white p-4">
        <table class="w-full text-left text-sm">
            <tr class="text-brand">@foreach (['Date', 'By', 'Cash', 'Float', 'Added', 'Taken out', 'Total', 'Difference', 'Note'] as $h) <th class="p-2">{{ $h }}</th> @endforeach</tr>
            @foreach ($history as $r)
                <tr class="border-t border-slate-100 {{ $r->cancelled_at ? 'text-slate-400 line-through' : '' }}">
                    <td class="p-2">{{ \Illuminate\Support\Carbon::parse($r->created_at)->timezone('Africa/Nairobi')->format('d M H:i') }}</td>
                    <td class="p-2">{{ $r->name }}</td>
                    @foreach ([$r->cash, $r->float_amount, $r->added, $r->removed, $r->total, $r->difference] as $v) <td class="p-2">{{ number_format($v, 2) }}</td> @endforeach
                    <td class="p-2">{{ $r->note }}</td>
                </tr>
            @endforeach
        </table>
        @can('settings') <button type="button" wire:click="cancelLast" wire:confirm="Cancel the latest count?" class="mt-2 text-sm text-red-600 underline">Cancel latest count</button> @endcan
    </div>
</div>

