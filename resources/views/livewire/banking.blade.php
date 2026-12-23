<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Cash and banking</h1>
    <div class="flex gap-2">
        <button type="button" wire:click="$set('tab', 'deposits')" class="rounded-lg border border-brand px-3 py-1">Deposits</button>
        <button type="button" wire:click="$set('tab', 'shift')" class="rounded-lg border border-brand px-3 py-1">Cash drawer</button>
    </div>
    @if ($message) <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p> @endif
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
    @php $box = 'rounded-lg border border-slate-300 bg-white p-2'; $btn = 'rounded-lg bg-brand px-4 py-2 text-white'; @endphp

    @if ($tab === 'deposits')
        <form wire:submit="deposit" class="grid gap-2 rounded-xl bg-white p-4 md:grid-cols-3">
            <select wire:model.live="source_id" class="{{ $box }}">
                <option value="">Source of money</option>
                @foreach ($sources as $s) <option value="{{ $s->id }}">{{ $s->name }} {{ $s->is_pharmacy ? '' : '(not pharmacy)' }}</option> @endforeach
            </select>
            <select wire:model="account_id" class="{{ $box }}">
                <option value="">Deposited to</option>
                @foreach ($accounts as $a) <option value="{{ $a->id }}">{{ $a->name }}</option> @endforeach
            </select>
            <input type="number" step="0.01" wire:model="amount" placeholder="Amount (KES)" class="{{ $box }}">
            <input type="date" wire:model="deposited_on" class="{{ $box }}">
            <input wire:model="reference" placeholder="Reference" class="{{ $box }}">
            <input wire:model="note" placeholder="Note" class="{{ $box }}">
            @if ($sources->firstWhere('id', $source_id)?->is_pharmacy)
                <label><input type="checkbox" wire:model="from_drawer"> Cash taken from the drawer</label>
            @endif
            <button type="submit" wire:loading.attr="disabled" class="{{ $btn }}">Record deposit</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <input type="date" wire:model.live="from" class="{{ $box }}">
            <input type="date" wire:model.live="to" class="{{ $box }}">
            <select wire:model.live="source_filter" class="{{ $box }}"><option value="">All sources</option>@foreach ($sources as $s) <option value="{{ $s->id }}">{{ $s->name }}</option> @endforeach</select>
            <select wire:model.live="account_filter" class="{{ $box }}"><option value="">All accounts</option>@foreach ($accounts as $a) <option value="{{ $a->id }}">{{ $a->name }}</option> @endforeach</select>
            <button type="button" wire:click="export" class="{{ $btn }}">Export to Excel (CSV)</button>
            @can('settings') <input wire:model="reason" placeholder="Reason (needed to reverse)" class="{{ $box }}"> @endcan
        </div>

        @php $active = $rows->whereNull('reversed_at'); @endphp

        <div class="grid gap-3 md:grid-cols-4">
            @foreach ([
                'Pharmacy money' => $active->where('is_pharmacy', 1)->sum('amount'),
                'Outside money (not income)' => $active->where('is_pharmacy', 0)->sum('amount'),
                'Total deposited' => $active->sum('amount'),
                'Awaiting confirmation' => $active->whereNull('confirmed_at')->sum('amount'),
            ] as $label => $value)
                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <p class="text-xl font-semibold text-brand">KES {{ number_format($value, 2) }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-3 md:grid-cols-2">
            @foreach (['source' => 'Totals by source', 'account' => 'Totals by account'] as $key => $title)
                <div class="rounded-xl bg-white p-4 text-sm shadow-sm">
                    <h2 class="font-semibold text-brand">{{ $title }}</h2>
                    @forelse ($active->groupBy($key) as $name => $items)
                        <p class="flex justify-between border-b border-slate-100 py-1">
                            <span>{{ $name }}{{ $key === 'source' && ! $items->first()->is_pharmacy ? ' (not pharmacy)' : '' }}</span>
                            <span>KES {{ number_format($items->sum('amount'), 2) }}</span>
                        </p>
                    @empty
                        <p>No deposits in this period.</p>
                    @endforelse
                </div>
            @endforeach
        </div>

        @foreach ([1 => 'Pharmacy money', 0 => 'Outside money - NOT PHARMACY INCOME'] as $flag => $title)
            @php $group = $rows->where('is_pharmacy', $flag); @endphp
            <div class="overflow-x-auto rounded-xl border-2 bg-white p-3 {{ $flag ? 'border-brand' : 'border-amber-500' }}">
                <h2 class="font-semibold">{{ $title }}: KES {{ number_format($group->whereNull('reversed_at')->sum('amount'), 2) }}</h2>
                <table class="w-full text-left text-sm">
                    @foreach ($group as $r)
                        <tr wire:key="d-{{ $r->id }}" class="border-t border-slate-100 {{ $r->reversed_at ? 'text-slate-400' : '' }}">
                            <td class="p-2">{{ $r->deposited_on }}</td>
                            <td class="p-2">{{ $r->source }}</td>
                            <td class="p-2">{{ $r->account }}</td>
                            <td class="p-2">{{ number_format($r->amount, 2) }}</td>
                            <td class="p-2">{{ $r->reference }} {{ $r->note }}</td>
                            <td class="p-2">{{ $r->by }}</td>
                            <td class="p-2">
                                {{ $r->reversed_at ? 'Reversed: '.$r->reverse_reason : ($r->confirmed_at ? 'Confirmed' : 'Pending') }}
                                @if (! $r->reversed_at && auth()->user()->can('settings'))
                                    @if (! $r->confirmed_at) <button type="button" wire:click="confirm({{ $r->id }})" class="text-brand underline">Confirm</button> @endif
                                    <button type="button" wire:click="reverse({{ $r->id }})" class="text-red-600 underline">Reverse</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach

        @can('settings')
            <div class="flex flex-wrap gap-2">
                <input wire:model="new_source" placeholder="New outside source" class="{{ $box }}"><button type="button" wire:click="addName('source')" class="{{ $btn }}">Add source</button>
                <input wire:model="new_account" placeholder="New account" class="{{ $box }}"><button type="button" wire:click="addName('account')" class="{{ $btn }}">Add account</button>
            </div>
        @endcan
    @else
        @if (! $shift)
            <form wire:submit="openShift" class="flex gap-2">
                <input type="number" step="0.01" wire:model="opening" placeholder="Opening cash" class="{{ $box }}"><button type="submit" class="{{ $btn }}">Open shift</button>
            </form>
        @else
            @can('settings') <p class="text-xl font-semibold">Expected in drawer: KES {{ number_format($drawer, 2) }}</p> @endcan
            <form wire:submit="cashOut" class="flex flex-wrap gap-2">
                <select wire:model="out_type" class="{{ $box }}"><option value="expense">Expense</option><option value="withdrawal">Owner withdrawal</option></select>
                <input type="number" step="0.01" wire:model="out_amount" placeholder="Amount" class="{{ $box }}">
                <input wire:model="out_note" placeholder="What for" class="{{ $box }}"><button type="submit" class="{{ $btn }}">Record cash out</button>
            </form>
            <form wire:submit="closeShift" class="flex flex-wrap gap-2">
                <input type="number" step="0.01" wire:model="counted" placeholder="Cash counted" class="{{ $box }}">
                <input wire:model="close_note" placeholder="Note" class="{{ $box }}"><button type="submit" wire:confirm="Close this shift?" class="{{ $btn }}">Close shift</button>
            </form>
        @endif
        <div class="rounded-xl bg-white p-3 text-sm">
            @foreach (auth()->user()->can('settings') ? $closed : [] as $c)
                <p>{{ \Illuminate\Support\Carbon::parse($c->closed_at)->timezone('Africa/Nairobi')->format('d M H:i') }} | Expected {{ number_format($c->expected, 2) }} | Counted {{ number_format($c->counted, 2) }} | Difference {{ number_format($c->counted - $c->expected, 2) }} {{ $c->note }}</p>
            @endforeach
        </div>
    @endif
</div>



