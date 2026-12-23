<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Supplier invoices</h1>
    <p>Total owed: KES {{ number_format($invoices->sum(fn ($p) => max(0, $p->balance())), 2) }}</p>
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr>
                @foreach (['Supplier', 'Invoice', 'Due', 'Total', 'Paid', 'Returned', 'Balance', ''] as $h) <th class="p-3">{{ $h }}</th> @endforeach
            </tr></thead>
            <tbody>
                @foreach ($invoices as $p)
                    <tr wire:key="i-{{ $p->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $p->supplier->name }}</td>
                        <td class="p-3">{{ $p->invoice_no ?: 'GRN-'.$p->id }}</td>
                        <td class="p-3 {{ $p->balance() > 0 && $p->due_on < \App\Models\Batch::today() ? 'text-red-600' : '' }}">{{ $p->due_on }}</td>
                        @foreach ([$p->total, $p->paid, $p->returned] as $v) <td class="p-3">{{ number_format($v, 2) }}</td> @endforeach
                        <td class="p-3">{{ $p->balance() < 0 ? 'Credit '.number_format(-$p->balance(), 2) : number_format($p->balance(), 2) }}</td>
                        <td class="space-x-3 whitespace-nowrap p-3 text-brand">
                            @can('settings') @if ($p->balance() > 0) <button type="button" wire:click="open('pay', {{ $p->id }})" class="underline">Pay</button> @endif @endcan
                            <button type="button" wire:click="open('return', {{ $p->id }})" class="underline">Return</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($mode)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="{{ $mode === 'pay' ? 'pay' : 'sendBack' }}" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6">
                <h2 class="text-lg font-semibold text-brand">{{ $mode === 'pay' ? 'Pay supplier' : 'Return to supplier' }}</h2>
                @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
                @if ($mode === 'pay')
                    <input type="number" step="0.01" wire:model="amount" placeholder="Amount" class="w-full rounded-lg border border-slate-300 p-2">
                    <select wire:model="method" class="w-full rounded-lg border border-slate-300 p-2">
                        <option value="bank">Bank</option><option value="mpesa">M-Pesa</option><option value="cheque">Cheque</option><option value="cash">Cash</option>
                    </select>
                    <input wire:model="reference" placeholder="Reference" class="w-full rounded-lg border border-slate-300 p-2">
                @else
                    <select wire:model="batch_id" class="w-full rounded-lg border border-slate-300 p-2">
                        <option value="">Item and batch</option>
                        @foreach ($batches as $b) <option value="{{ $b->id }}">{{ $b->product->name }} {{ $b->batch_no }} ({{ $b->remaining }} left)</option> @endforeach
                    </select>
                    <input type="number" wire:model="quantity" placeholder="Units" class="w-full rounded-lg border border-slate-300 p-2">
                    <input wire:model="reason" placeholder="Reason" class="w-full rounded-lg border border-slate-300 p-2">
                @endif
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="close" class="underline">Close</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>
