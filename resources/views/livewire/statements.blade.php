<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Financial statements</h1>
    @php $box = 'rounded-lg border border-slate-300 bg-white p-2'; $row = 'flex justify-between border-b border-slate-100 py-1'; $n = fn ($v) => number_format($v, 2); @endphp
    <div class="flex flex-wrap gap-2">
        @foreach (['pl' => 'Profit and loss', 'bs' => 'Balance sheet', 'cf' => 'Cash flow', 'reconcile' => 'Reconciliation', 'close' => 'Month end'] as $k => $name)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="rounded-lg border border-brand px-3 py-1 {{ $tab === $k ? 'bg-brand text-white' : 'text-brand' }}">{{ $name }}</button>
        @endforeach
        @if (in_array($tab, ['pl', 'cf'])) <label>From <input type="date" wire:model.live="from" class="{{ $box }}"></label> @endif
        @if ($tab !== 'close') <label>To <input type="date" wire:model.live="to" class="{{ $box }}"></label> @endif
    </div>
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

    <div class="max-w-3xl rounded-xl bg-white p-4 text-sm">
        @if ($tab === 'pl')
            @php $net = 0; @endphp
            @foreach (['income' => ['Income', -1], 'expense' => ['Costs and expenses', 1]] as $type => [$title, $sign])
                <h2 class="pt-2 font-semibold text-brand">{{ $title }}</h2>
                @php $total = 0; @endphp
                @foreach ($accounts->where('type', $type) as $a)
                    @php $v = $sign * ($period[$a->code] ?? 0); $total += $v; @endphp
                    @if (round($v, 2) != 0) <p class="{{ $row }}"><span>{{ $a->name }}</span><span>{{ $n($v) }}</span></p> @endif
                @endforeach
                <p class="{{ $row }} font-semibold"><span>Total</span><span>{{ $n($total) }}</span></p>
                @php $net += $type === 'income' ? $total : -$total; @endphp
            @endforeach
            <p class="pt-3 text-lg font-bold {{ $net < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $net < 0 ? 'Loss' : 'Profit' }}: KES {{ $n(abs($net)) }}</p>
        @elseif ($tab === 'bs')
            @php $totals = []; @endphp
            @foreach (['asset' => ['Assets', 1], 'liability' => ['Liabilities', -1], 'equity' => ['Equity', -1]] as $type => [$title, $sign])
                <h2 class="pt-2 font-semibold text-brand">{{ $title }}</h2>
                @php $total = 0; @endphp
                @foreach ($accounts->where('type', $type) as $a)
                    @php $v = $sign * ($balances[$a->code] ?? 0); $total += $v; @endphp
                    @if (round($v, 2) != 0) <p class="{{ $row }}"><span>{{ $a->name }}</span><span>{{ $n($v) }}</span></p> @endif
                @endforeach
                @if ($type === 'equity') <p class="{{ $row }}"><span>Profit kept to date</span><span>{{ $n($earnings) }}</span></p> @php $total += $earnings; @endphp @endif
                <p class="{{ $row }} font-semibold"><span>Total {{ strtolower($title) }}</span><span>{{ $n($total) }}</span></p>
                @php $totals[$type] = $total; @endphp
            @endforeach
            @php $gap = round($totals['asset'] - $totals['liability'] - $totals['equity'], 2); @endphp
            <p class="pt-3 font-bold {{ $gap ? 'text-red-600' : 'text-green-700' }}">{{ $gap ? 'Does not balance by '.$n($gap) : 'Balanced' }}</p>
        @elseif ($tab === 'cf')
            <p class="{{ $row }} font-semibold"><span>Opening cash, bank and M-Pesa</span><span>{{ $n($opening) }}</span></p>
            @foreach ($flows as $name => $v) <p class="{{ $row }}"><span>{{ $name }}</span><span>{{ $n($v) }}</span></p> @endforeach
            <p class="{{ $row }} font-bold"><span>Closing balance</span><span>{{ $n($opening + $flows->sum()) }}</span></p>
        @elseif ($tab === 'reconcile')
            <div class="flex flex-wrap gap-2">
                <select wire:model.live="account" class="{{ $box }}"><option value="1010">Bank</option><option value="1020">M-Pesa</option>@foreach ($accounts as $a) @if (str_starts_with($a->code, '1010.')) <option value="{{ $a->code }}">{{ $a->name }}</option> @endif @endforeach</select>
                <input type="number" step="0.01" wire:model.live.debounce.500ms="statement" placeholder="Statement closing balance" class="{{ $box }}">
            </div>
            <p class="py-2">Tick what appears on the statement. Difference: <b>{{ $n($difference) }}</b></p>
            @foreach ($open as $l)
                <label wire:key="{{ $l['key'] }}" class="{{ $row }}"><span><input type="checkbox" wire:model.live="ticked.{{ $l['key'] }}"> {{ $l['date'] }} {{ $l['memo'] }}</span><span>{{ $n($l['amount']) }}</span></label>
            @endforeach
            <button type="button" wire:click="reconcile" class="mt-3 rounded-lg bg-brand px-4 py-2 text-white">Save reconciliation</button>
        @else
            <p>Books closed up to: <b>{{ $closed ?? 'not closed' }}</b></p>
            @can('settings')
                <p class="py-2">Choose the last day of a finished month.</p>
                <input type="date" wire:model="close_to" class="{{ $box }}">
                <button type="button" wire:click="close" wire:confirm="Close the books up to this date?" class="rounded-lg bg-brand px-4 py-2 text-white">Close</button>
                @if ($closed) <button type="button" wire:click="close(true)" wire:confirm="Reopen all closed months?" class="ml-2 text-red-600 underline">Reopen</button> @endif
            @endcan
        @endif
    </div>
</div>

