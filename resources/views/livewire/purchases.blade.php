<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-brand">Purchases</h1>
        <button type="button" wire:click="create" class="rounded-lg bg-brand px-4 py-2 text-white">Receive stock</button>
    </div>
    @if ($message)
        <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p>
    @endif
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white">
                <tr>
                    @foreach (['Product', 'Supplier', 'Batch', 'Made', 'Expires', 'Received', 'Left', 'Cost / unit'] as $heading)
                        <th class="p-3">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr wire:key="b-{{ $batch->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $batch->product->name }}</td>
                        <td class="p-3">{{ $batch->purchase->supplier->name }}</td>
                        <td class="p-3">{{ $batch->batch_no ?? '-' }}</td>
                        <td class="p-3">{{ $batch->made_on?->format('d M Y') ?? '-' }}</td>
                        <td class="p-3 {{ $batch->expires_on?->isPast() ? 'text-red-600' : ($batch->expires_on?->lte(now()->addDays(90)) ? 'text-amber-600' : '') }}">{{ $batch->expires_on?->format('d M Y') ?? '-' }}</td>
                        <td class="p-3">{{ $batch->quantity }}</td>
                        <td class="p-3">{{ $batch->remaining }}</td>
                        <td class="p-3">{{ number_format($batch->unit_cost, 2) }} @can('settings') <button type="button" wire:click="openFix({{ $batch->id }})" class="ml-3 text-brand underline">Correct</button> @endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-3">No stock received yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.correct') {{ $batches->links() }}

    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="max-h-full w-full max-w-2xl space-y-3 overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-brand">Receive stock</h2>
                @foreach ($errors->all() as $error)
                    <p class="text-sm text-red-600">{{ $error }}</p>
                @endforeach
                <div class="grid gap-3 text-sm md:grid-cols-3">
                    <label>Supplier
                        <select wire:model="supplier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Choose</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Invoice number
                        <input wire:model="invoice_no" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label>Date received
                        <input type="date" wire:model="received_on" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                </div>

                @foreach ($lines as $i => $line)
                    <div wire:key="line-{{ $i }}" class="grid gap-3 rounded-lg border border-slate-200 p-3 text-sm md:grid-cols-3">
                        <label class="md:col-span-3">Product
                            <select wire:model.live="lines.{{ $i }}.product_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Choose</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} (pack of {{ $product->pack_size }})</option>
                                @endforeach
                            </select>
                        </label>
                        @foreach (['batch_no' => ['Batch number', 'text'], 'made_on' => ['Production date', 'date'], 'expires_on' => ['Expiry date', 'date'], 'packs' => ['Full packs', 'number'], 'loose' => ['Loose units', 'number'], 'pack_cost' => ['Buying price per pack', 'number']] as $field => [$label, $type])
                            <label>{{ $label }}
                                <input type="{{ $type }}" step="0.01" wire:model="lines.{{ $i }}.{{ $field }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </label>
                        @endforeach
                        @if (count($lines) > 1)
                            <button type="button" wire:click="removeLine({{ $i }})" class="text-left text-red-600 underline">Remove item</button>
                        @endif
                    </div>
                @endforeach

                <button type="button" wire:click="addLine" class="text-brand underline">+ Add another item</button>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancel" class="px-3 underline">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save stock</button>
                </div>
            </form>
        </div>
    @endif
</div>

