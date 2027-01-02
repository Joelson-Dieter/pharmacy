<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Sales</h1>

    @if ($lastSaleId)
        <p class="rounded-lg bg-green-100 p-3 text-green-800">
            Sale complete. @include('partials.payer', ['saleId' => $lastSaleId]) <a href="{{ route('receipt', $lastSaleId) }}" target="_blank" class="font-semibold underline">Print receipt</a>
        </p>
    @endif
    @foreach ($errors->all() as $error) <p class="text-sm text-red-600">{{ $error }}</p> @endforeach

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="space-y-3">
            <form wire:submit="quickAdd">
                <input wire:model.live.debounce.300ms="search" autofocus placeholder="Scan barcode or search..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
            </form>
            <div class="rounded-xl bg-white shadow-sm">
                @forelse ($results as $p)
                    <button type="button" wire:key="p-{{ $p->id }}" wire:click="add({{ $p->id }})" @disabled(! $p->stock)
                            class="flex w-full justify-between border-b border-slate-100 p-3 text-left hover:bg-slate-50 disabled:opacity-50">
                        <span>{{ $p->name }} {{ $p->medicine?->prescription_only ? '(Rx)' : '' }}</span>
                        <span>{{ (int) $p->stock }} left | KES {{ number_format($p->selling_price, 2) }}</span>
                    </button>
                @empty
                    <p class="p-3">No products found.</p>
                @endforelse
            </div>
        </div>

        <form wire:submit="checkout" class="space-y-3 rounded-xl bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-brand">Cart</h2>
            @php $stockCheck = \App\Services\StockCheck::cart($cart); @endphp
            @foreach ($stockCheck['short'] as $message)
                <p class="rounded-lg bg-red-100 p-3 text-sm font-semibold text-red-700">{{ $message }}</p>
            @endforeach
            @foreach ($stockCheck['low'] as $message)
                <p class="rounded-lg bg-amber-100 p-2 text-sm text-amber-800">{{ $message }}</p>
            @endforeach
            @include('partials.rx')
            @forelse ($lines as $p)
                <div wire:key="c-{{ $p->id }}" class="flex items-center gap-2 text-sm">
                    <span class="flex-1">{{ $p->name }}</span>
                    <input type="number" min="1" wire:model.live.debounce.300ms="cart.{{ $p->id }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1">
                    <input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="prices.{{ $p->id }}" placeholder="{{ $p->selling_price }}" title="Price per unit" class="w-24 rounded-lg border border-slate-300 px-2 py-1">
                    <span class="w-24 text-right">{{ number_format($this->priceFor($p) * max(0, (int) $cart[$p->id]), 2) }}</span>
                    <button type="button" wire:click="remove({{ $p->id }})" class="text-red-600">Remove</button>
                </div>
            @empty
                <p class="text-sm text-slate-500">Cart is empty.</p>
            @endforelse

            <p class="text-right text-2xl font-bold text-brand">KES {{ number_format($total, 2) }}</p>

            <select wire:model.live="method" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="cash">Cash</option>
                <option value="mpesa">M-Pesa</option>
                <option value="split">Cash + M-Pesa</option><option value="pochi">Pochi la Biashara</option><option value="credit">Credit</option>
            </select>
            @if ($method === 'credit')
                <select wire:model="customer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Choose customer</option>
                    @foreach (\App\Models\Customer::orderBy('name')->get() as $c) <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option> @endforeach
                </select>
            @endif
            @if ($method === 'split')
                <input type="number" step="0.01" wire:model.live.debounce.300ms="mpesa_amount" placeholder="M-Pesa amount" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @endif
            @if (in_array($method, ['mpesa', 'split', 'pochi']))
                @if ($method !== 'pochi') @include('partials.stk') @endif
                <input wire:model="mpesa_code" maxlength="10" placeholder="M-Pesa code" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @endif
            @if (in_array($method, ['cash', 'split']))
                <input type="number" step="0.01" wire:model.live.debounce.300ms="tendered" placeholder="Cash given" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @php $due = $total - ($method === 'split' ? (float) $mpesa_amount : 0); @endphp
                @if (is_numeric($tendered) && $tendered >= $due)
                    <p class="font-semibold text-green-700">Change: KES {{ number_format($tendered - $due, 2) }}</p>
                @endif
            @endif
            @if ($needsRx)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="rx_seen"> Prescription seen</label>
            @endif

            <button type="submit" wire:loading.attr="disabled" @disabled(! $cart || $stockCheck['short']) class="w-full rounded-lg bg-brand py-3 font-semibold text-white disabled:opacity-50">Complete sale</button>
        </form>
    </div>

    <div class="text-sm">
        <span class="font-semibold">Recent receipts:</span>
        @foreach ($recent as $sale)
            <a href="{{ route('receipt', $sale->id) }}" target="_blank" class="ml-3 text-brand underline">#{{ $sale->id }} (KES {{ number_format($sale->total, 2) }})</a>
        @endforeach
    </div>
</div>










