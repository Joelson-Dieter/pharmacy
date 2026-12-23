<div class="space-y-4">
    <div class="flex justify-between">
        <h1 class="text-2xl font-semibold text-brand">Purchase orders</h1>
        <button type="button" wire:click="create" class="rounded-lg bg-brand px-4 py-2 text-white">New order</button>
    </div>
    <div class="rounded-xl bg-white shadow-sm">
        @forelse ($orders as $o)
            <div wire:key="o-{{ $o->id }}" class="flex flex-wrap gap-4 border-b border-slate-100 p-3">
                <span class="flex-1">PO-{{ $o->id }} | {{ $o->supplier->name }} | KES {{ number_format($o->items->sum(fn ($i) => $i->packs * $i->pack_cost), 2) }} | {{ ucfirst($o->status) }}</span>
                <a href="{{ route('order-print', $o->id) }}" target="_blank" class="text-brand underline">Print</a>
                @if ($o->status === 'ordered')
                    <a href="{{ route('purchases', ['order' => $o->id]) }}" class="text-brand underline">Receive</a>
                    <button type="button" wire:click="cancelOrder({{ $o->id }})" wire:confirm="Cancel this order?" class="text-red-600 underline">Cancel</button>
                @endif
            </div>
        @empty
            <p class="p-3">No orders yet.</p>
        @endforelse
    </div>
    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="max-h-full w-full max-w-xl space-y-3 overflow-y-auto rounded-xl bg-white p-6">
                <h2 class="text-lg font-semibold text-brand">New order</h2>
                @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
                <select wire:model="supplier_id" class="w-full rounded-lg border border-slate-300 p-2">
                    <option value="">Supplier</option>
                    @foreach ($suppliers as $s) <option value="{{ $s->id }}">{{ $s->name }}</option> @endforeach
                </select>
                @foreach ($lines as $i => $line)
                    <div wire:key="l-{{ $i }}" class="grid grid-cols-4 gap-2">
                        <select wire:model.live="lines.{{ $i }}.product_id" class="col-span-2 rounded-lg border border-slate-300 p-2">
                            <option value="">Product</option>
                            @foreach ($products as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach
                        </select>
                        <input type="number" wire:model="lines.{{ $i }}.packs" placeholder="Packs" class="rounded-lg border border-slate-300 p-2">
                        <input type="number" step="0.01" wire:model="lines.{{ $i }}.pack_cost" placeholder="Cost/pack" class="rounded-lg border border-slate-300 p-2">
                    </div>
                @endforeach
                <button type="button" wire:click="addLine" class="text-brand underline">+ Add item</button>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="close" class="underline">Close</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Save order</button>
                </div>
            </form>
        </div>
    @endif
</div>
