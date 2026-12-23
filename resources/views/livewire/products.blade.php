<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-brand">Products</h1>
        <button type="button" wire:click="create" class="rounded-lg bg-brand px-4 py-2 text-white">Add product</button>
    </div>

    @if ($message)
        <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p>
    @endif

    <input wire:model.live.debounce.300ms="search" placeholder="Search name or scan barcode..."
           class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2">

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white">
                <tr>
                    <th class="p-3">Product</th><th class="p-3">Unit</th><th class="p-3">Pack size</th>
                    <th class="p-3">Buying / unit</th><th class="p-3">Selling / unit</th>
                    <th class="p-3">Profit / unit</th><th class="p-3">Profit / pack</th><th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $cost = $product->pack_cost === null ? null : $product->pack_cost / $product->pack_size;
                        $profit = $cost === null ? null : $product->selling_price - $cost;
                    @endphp
                    <tr wire:key="product-{{ $product->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $product->name }}</td>
                        <td class="p-3">{{ $product->unit }}</td>
                        <td class="p-3">{{ $product->pack_size }}</td>
                        <td class="p-3">{{ $cost === null ? '-' : number_format($cost, 2) }}</td>
                        <td class="p-3">{{ number_format($product->selling_price, 2) }}</td>
                        <td class="p-3 {{ $profit < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $profit === null ? '-' : number_format($profit, 2) }}</td>
                        <td class="p-3 {{ $profit < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $profit === null ? '-' : number_format($profit * $product->pack_size, 2) }}</td>
                        <td class="p-3">
                            <button type="button" wire:click="edit({{ $product->id }})"
                                    class="rounded-lg border border-brand px-3 py-1 text-brand">Edit</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-3">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}

    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="max-h-full w-full max-w-md space-y-3 overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-brand">{{ $editingId ? 'Edit product' : 'Add product' }}</h2>

                @foreach ($errors->all() as $error)
                    <p class="text-sm text-red-600">{{ $error }}</p>
                @endforeach

                <label class="block text-sm">Medicine
                    <select wire:model="medicine_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Not a medicine</option>
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->id }}">{{ $medicine->generic_name }} {{ $medicine->strength }} ({{ $medicine->dosage_form }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm">Brand or item name
                    <input wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block text-sm">Barcode (optional)
                    <input wire:model="barcode" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block text-sm">Unit you sell (Tablet, Capsule, Bottle)
                    <input wire:model="unit" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block text-sm">Units in one pack
                    <input type="number" min="1" wire:model.live.debounce.400ms="pack_size" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block text-sm">Buying price for ONE PACK (KES)
                    <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="pack_cost" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block text-sm">Selling price for ONE UNIT (KES)
                    <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="selling_price" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>

                @if (is_numeric($pack_cost) && is_numeric($selling_price) && (int) $pack_size > 0)
                    @php $packProfit = $selling_price * (int) $pack_size - $pack_cost; @endphp
                    <div class="rounded-lg p-3 text-sm {{ $packProfit < 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-800' }}">
                        <p>Buying value per pack: KES {{ number_format($pack_cost, 2) }}</p>
                        <p>Selling value per pack: KES {{ number_format($selling_price * (int) $pack_size, 2) }}</p>
                        <p class="font-semibold">Likely profit per pack: KES {{ number_format($packProfit, 2) }}</p>
                    </div>
                @endif

                <label class="block text-sm">Alert when units fall to
                    <input type="number" min="0" wire:model="reorder_level" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>

                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancel" class="px-3 underline">Cancel</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">{{ $editingId ? 'Update' : 'Save' }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
