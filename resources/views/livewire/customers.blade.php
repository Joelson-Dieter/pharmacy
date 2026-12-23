<div class="space-y-4">
    <div class="flex justify-between">
        <h1 class="text-2xl font-semibold text-brand">Customers</h1>
        <button type="button" wire:click="open('edit')" class="rounded-lg bg-brand px-4 py-2 text-white">Add customer</button>
    </div>
    <input wire:model.live.debounce.300ms="search" placeholder="Search name or phone..." class="rounded-lg border border-slate-300 bg-white px-3 py-2">
    <label class="ml-3"><input type="checkbox" wire:model.live="overdueOnly"> Overdue only</label>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr>
                @foreach (['Name', 'Phone', 'Limit', 'Balance', 'Overdue', ''] as $h) <th class="p-3">{{ $h }}</th> @endforeach
            </tr></thead>
            <tbody>
                @foreach ($customers as $c)
                    <tr wire:key="c-{{ $c->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $c->name }}</td>
                        <td class="p-3">{{ $c->phone }}</td>
                        <td class="p-3">{{ number_format($c->credit_limit, 2) }}</td>
                        <td class="p-3">{{ number_format($c->balance(), 2) }}</td>
                        <td class="p-3 text-red-600">{{ number_format($c->overdue(), 2) }}</td>
                        <td class="space-x-3 whitespace-nowrap p-3 text-brand">
                            <button type="button" wire:click="open('pay', {{ $c->id }})" class="underline">Receive payment</button>
                            <a href="{{ route('statement', $c->id) }}" target="_blank" class="underline">Statement</a>
                            <button type="button" wire:click="open('edit', {{ $c->id }})" class="underline">Edit</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($mode)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="{{ $mode === 'pay' ? 'pay' : 'save' }}" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-brand">{{ $mode === 'pay' ? 'Receive payment' : 'Customer' }}</h2>
                @foreach ($errors->all() as $error) <p class="text-sm text-red-600">{{ $error }}</p> @endforeach
                @if ($mode === 'pay')
                    <input type="number" step="0.01" wire:model="amount" placeholder="Amount (KES)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <select wire:model.live="method" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="cash">Cash</option><option value="mpesa">M-Pesa</option>
                    </select>
                    @if ($method === 'mpesa')
                        <input wire:model="mpesa_code" placeholder="M-Pesa code" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @endif
                @else
                    @foreach (['name' => 'Name', 'phone' => 'Phone', 'credit_limit' => 'Credit limit (KES)', 'payment_days' => 'Days to pay'] as $f => $label)
                        <label class="block text-sm">{{ $label }}
                            <input wire:model="{{ $f }}" @disabled(in_array($f, ['credit_limit', 'payment_days']) && ! auth()->user()->can('settings')) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                        </label>
                    @endforeach
                @endif
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancel" class="underline">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>
