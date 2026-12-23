<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">VAT</h1>
    <label class="block"><input type="checkbox" wire:model.live="registered"> This pharmacy is VAT registered (show VAT on receipts)</label>
    <div class="flex flex-wrap gap-2">
        <input type="date" wire:model.live="from" class="rounded-lg border border-slate-300 bg-white p-2">
        <input type="date" wire:model.live="to" class="rounded-lg border border-slate-300 bg-white p-2">
        <button type="button" wire:click="export" class="rounded-lg bg-brand px-4 py-2 text-white">Export CSV</button>
    </div>
    <div class="rounded-xl bg-white p-4 text-sm">
        <p class="grid grid-cols-4 font-semibold text-brand"><span>Category</span><span>Sales incl. VAT</span><span>Net</span><span>VAT</span></p>
        @foreach ($rows as $r)
            <p class="grid grid-cols-4 border-t border-slate-100 py-1"><span>{{ $r->label }}</span><span>{{ number_format($r->gross, 2) }}</span><span>{{ number_format($r->net, 2) }}</span><span>{{ number_format($r->vat, 2) }}</span></p>
        @endforeach
        <p class="border-t pt-2 font-bold">Output VAT: KES {{ number_format($rows->sum('vat'), 2) }}</p>
    </div>
    <h2 class="font-semibold text-brand">Product categories ({{ $unset }} not classified)</h2>
    <input wire:model.live.debounce.300ms="search" placeholder="Search product..." class="rounded-lg border border-slate-300 bg-white p-2">
    <div class="rounded-xl bg-white p-4 text-sm">
        @foreach ($products as $p)
            <div wire:key="t-{{ $p->id }}" class="flex justify-between border-b border-slate-100 py-1">
                <span>{{ $p->name }}</span>
                <select wire:change="setTax({{ $p->id }}, $event.target.value)" class="rounded-lg border border-slate-300 p-1">
                    <option value="">Not classified</option>
                    @foreach (\App\Models\SaleItem::TAXES as $key => [$label]) <option value="{{ $key }}" @selected($p->tax_type === $key)>{{ $label }}</option> @endforeach
                </select>
            </div>
        @endforeach
    </div>
</div>
