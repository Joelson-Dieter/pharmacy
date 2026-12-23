<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Returns and voids</h1>
    @php $box = 'rounded-lg border border-slate-300 bg-white p-2'; @endphp
    @if ($noteId) <p class="rounded-lg bg-green-100 p-3">Credit note created. <a href="{{ route('receipt', $noteId) }}" target="_blank" class="underline">Print</a></p> @endif
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

    <form wire:submit="find" class="flex gap-2">
        <input type="number" wire:model="number" placeholder="Receipt number" class="{{ $box }}">
        <button type="submit" class="rounded-lg bg-brand px-4 text-white">Find sale</button>
    </form>

    @if ($saleId)
        <div class="space-y-3 rounded-xl bg-white p-4 text-sm">
            <h2 class="font-semibold text-brand">Receipt #{{ $saleId }}</h2>
            @foreach ($items as $i)
                <div wire:key="r-{{ $i->id }}" class="flex flex-wrap items-center gap-3 border-b border-slate-100 py-1">
                    <span class="flex-1">{{ $i->product->name }} @ {{ number_format($i->unit_price, 2) }} ({{ $i->left }} returnable)</span>
                    <input type="number" min="0" max="{{ $i->left }}" wire:model="qty.{{ $i->id }}" placeholder="Qty" class="{{ $box }} w-24">
                    <label><input type="checkbox" wire:model="restock.{{ $i->id }}"> Put back in stock</label>
                </div>
            @endforeach
            <div class="flex flex-wrap gap-2">
                <input wire:model="reason" placeholder="Reason" class="{{ $box }} flex-1">
                <select wire:model="method" class="{{ $box }}"><option value="cash">Refund cash</option><option value="mpesa">Refund M-Pesa</option></select>
                <input wire:model="reference" placeholder="M-Pesa refund code" class="{{ $box }}">
            </div>
            <div class="flex gap-3">
                <button type="button" wire:click="save" wire:confirm="Create this credit note?" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Return selected</button>
                <button type="button" wire:click="void" wire:confirm="Void the whole sale?" wire:loading.attr="disabled" class="rounded-lg border border-red-600 px-4 py-2 text-red-600">Void sale</button>
            </div>
        </div>
    @endif

    <div class="rounded-xl bg-white p-4 text-sm">
        <h2 class="font-semibold text-brand">Recent credit notes</h2>
        @foreach ($notes as $n)
            <p class="border-b border-slate-100 py-1"><a href="{{ route('receipt', $n->id) }}" target="_blank" class="underline">#{{ $n->id }}</a> for receipt #{{ $n->original_sale_id }} | KES {{ number_format(-$n->total, 2) }} | {{ $n->reason }}</p>
        @endforeach
    </div>
</div>
