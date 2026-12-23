<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Expenses</h1>
    @php $box = 'rounded-lg border border-slate-300 bg-white p-2'; $btn = 'rounded-lg bg-brand px-4 py-2 text-white'; @endphp

    <div class="flex flex-wrap gap-2">
        @foreach (['register' => 'Register', 'recurring' => 'Recurring', 'payments' => 'Payments', 'pl' => 'Profit and loss'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" class="rounded-lg border border-brand px-3 py-1 {{ $tab === $key ? 'bg-brand text-white' : 'text-brand' }}">{{ $label }}</button>
        @endforeach
        @if ($tab !== 'recurring')
            <input type="date" wire:model.live="from" class="{{ $box }}"><input type="date" wire:model.live="to" class="{{ $box }}">
        @endif
    </div>
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

    @if (in_array($tab, ['register', 'recurring']))
        <form wire:submit="save" class="grid gap-2 rounded-xl bg-white p-4 md:grid-cols-3">
            <select wire:model="category" class="{{ $box }}">
                <option value="">Category</option>
                @foreach (\App\Livewire\Expenses::CATEGORIES as $c) <option>{{ $c }}</option> @endforeach
            </select>
            <input wire:model="payee" placeholder="Paid to" class="{{ $box }}">
            <input type="number" step="0.01" wire:model="amount" placeholder="Amount (KES)" class="{{ $box }}">
            <label class="text-sm">{{ $tab === 'recurring' ? 'First due date' : 'Expense date' }} <input type="date" wire:model="date" class="{{ $box }} w-full"></label>
            @if ($tab === 'recurring')
                <select wire:model="frequency" class="{{ $box }}"><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="yearly">Yearly</option></select>
            @else
                <input wire:model="note" placeholder="Details" class="{{ $box }}">
            @endif
            <button type="submit" wire:loading.attr="disabled" class="{{ $btn }}">{{ $tab === 'recurring' ? 'Add recurring' : 'Add expense' }}</button>
        </form>
    @endif

    @if ($tab === 'register')
        <p class="font-semibold">Total: KES {{ number_format($expenses->sum('amount'), 2) }} | Paid: KES {{ number_format($expenses->sum('paid'), 2) }} | All unpaid bills: KES {{ number_format($unpaid, 2) }}</p>
        <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand text-white"><tr>@foreach (['Date', 'Category', 'Paid to', 'Details', 'Amount', 'Paid', 'Balance', ''] as $h) <th class="p-3">{{ $h }}</th> @endforeach</tr></thead>
                <tbody>
                    @foreach ($expenses as $x)
                        <tr wire:key="x-{{ $x->id }}" class="border-t border-slate-100">
                            <td class="p-3">{{ $x->incurred_on }}</td><td class="p-3">{{ $x->category }}</td><td class="p-3">{{ $x->payee }}</td><td class="p-3">{{ $x->note }}</td>
                            <td class="p-3">{{ number_format($x->amount, 2) }}</td><td class="p-3">{{ number_format($x->paid, 2) }}</td>
                            <td class="p-3 {{ $x->amount > $x->paid ? 'text-red-600' : 'text-green-700' }}">{{ number_format($x->amount - $x->paid, 2) }}</td>
                            <td class="space-x-2 whitespace-nowrap p-3">
                                @if ($x->amount > $x->paid) <button type="button" wire:click="$set('payId', {{ $x->id }})" class="text-brand underline">Pay</button> @endif
                                @if ($x->paid == 0) <button type="button" wire:click="void({{ $x->id }})" wire:confirm="Remove this expense?" class="text-red-600 underline">Void</button> @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($tab === 'recurring')
        <div class="rounded-xl bg-white p-4 text-sm">
            @foreach ($recurring as $r)
                <p wire:key="r-{{ $r->id }}" class="flex flex-wrap justify-between gap-2 border-b border-slate-100 py-2">
                    <span>{{ $r->category }} | {{ $r->payee }} | KES {{ number_format($r->amount, 2) }} | {{ ucfirst($r->frequency) }} | Next: {{ $r->active ? \App\Services\Figures::nextDate($r->starts_on, $r->frequency, $r->generated) : 'Paused' }}</span>
                    <button type="button" wire:click="toggle({{ $r->id }})" class="text-brand underline">{{ $r->active ? 'Pause' : 'Resume' }}</button>
                </p>
            @endforeach
        </div>
    @elseif ($tab === 'payments')
        <p class="font-semibold">Total paid: KES {{ number_format($payments->sum('amount'), 2) }}</p>
        <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand text-white"><tr>@foreach (['Date paid', 'Paid to', 'Category', 'Method', 'Reference', 'Amount', 'By'] as $h) <th class="p-3">{{ $h }}</th> @endforeach</tr></thead>
                <tbody>
                    @foreach ($payments as $p)
                        <tr class="border-t border-slate-100">@foreach ([$p->paid_on, $p->payee, $p->category, ucfirst($p->method), $p->reference, number_format($p->amount, 2), $p->by] as $v) <td class="p-3">{{ $v }}</td> @endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        @php $net = $summary['Net profit (estimate)']; @endphp
        <div class="rounded-xl p-6 text-center text-2xl font-bold {{ $net < 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-800' }}">
            {{ $net < 0 ? 'LOSS' : ($net > 0 ? 'PROFIT' : 'BREAK EVEN') }}: KES {{ number_format(abs($net), 2) }}
        </div>
        <div class="max-w-xl rounded-xl bg-white p-4">
            <p class="flex justify-between py-1"><span>Sales</span><span>{{ number_format($summary['Sales'], 2) }}</span></p>
            <p class="flex justify-between py-1"><span>Less cost of goods sold</span><span>{{ number_format($summary['Cost of goods sold'], 2) }}</span></p>
            <p class="flex justify-between border-t py-1 font-semibold"><span>Gross profit</span><span>{{ number_format($summary['Gross profit'], 2) }}</span></p>
            <p class="pt-2 font-semibold text-brand">Expenses</p>
            @foreach ($breakdown as $name => $value) <p class="flex justify-between py-1 pl-4"><span>{{ $name }}</span><span>{{ number_format($value, 2) }}</span></p> @endforeach
            <p class="flex justify-between border-t py-1"><span>Total expenses</span><span>{{ number_format($summary['Expenses'], 2) }}</span></p>
            <p class="flex justify-between py-1"><span>Stock losses / gains</span><span>{{ number_format($summary['Stock losses / gains'], 2) }}</span></p>
            <p class="flex justify-between border-t py-1 font-bold"><span>Net result</span><span>{{ number_format($net, 2) }}</span></p>
        </div>
    @endif

    @if ($payId)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="pay" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6">
                <h2 class="text-lg font-semibold text-brand">Pay expense</h2>
                @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
                <input type="number" step="0.01" wire:model="pay_amount" placeholder="Amount" class="{{ $box }} w-full">
                <select wire:model.live="method" class="{{ $box }} w-full"><option value="bank">Bank</option><option value="mpesa">M-Pesa</option><option value="cheque">Cheque</option><option value="cash">Cash</option></select>
                <input wire:model="reference" placeholder="Reference" class="{{ $box }} w-full">
                <input type="date" wire:model="paid_on" class="{{ $box }} w-full">
                @if ($method === 'cash') <label class="block"><input type="checkbox" wire:model="from_drawer"> Paid from the cash drawer</label> @endif
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="closePay" class="underline">Close</button>
                    <button type="submit" wire:loading.attr="disabled" class="{{ $btn }}">Save payment</button>
                </div>
            </form>
        </div>
    @endif
</div>
