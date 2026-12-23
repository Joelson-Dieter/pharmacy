<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Accounting</h1>
    @php $box = 'rounded-lg border border-slate-300 bg-white p-2'; $dr = fn ($v) => $v > 0 ? number_format($v, 2) : ''; $cr = fn ($v) => $v < 0 ? number_format(-$v, 2) : ''; @endphp
    <div class="flex flex-wrap gap-2">
        @foreach (['trial' => 'Trial balance', 'ledger' => 'General ledger', 'journal' => 'Journals and opening balances'] as $k => $label)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="rounded-lg border border-brand px-3 py-1 {{ $tab === $k ? 'bg-brand text-white' : 'text-brand' }}">{{ $label }}</button>
        @endforeach
        @if ($tab === 'ledger')
            <select wire:model.live="account" class="{{ $box }}">@foreach ($accounts as $a) <option value="{{ $a->code }}">{{ $a->code }} {{ $a->name }}</option> @endforeach</select>
            <label>From <input type="date" wire:model.live="from" class="{{ $box }}"></label>
        @endif
        <label>To <input type="date" wire:model.live="to" class="{{ $box }}"></label>
    </div>

    @if ($tab === 'trial')
        <div class="overflow-x-auto rounded-xl bg-white p-4"><table class="w-full text-left text-sm">
            <tr class="text-brand"><th>Code</th><th>Account</th><th>Debit</th><th>Credit</th></tr>
            @foreach ($accounts as $a)
                @continue(! ($balances[$a->code] ?? 0))
                <tr class="border-t border-slate-100"><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td>{{ $dr($balances[$a->code]) }}</td><td>{{ $cr($balances[$a->code]) }}</td></tr>
            @endforeach
            <tr class="border-t font-bold"><td></td><td>Total</td><td>{{ number_format($balances->filter(fn ($v) => $v > 0)->sum(), 2) }}</td><td>{{ number_format(-$balances->filter(fn ($v) => $v < 0)->sum(), 2) }}</td></tr>
        </table></div>
    @elseif ($tab === 'ledger')
        <div class="overflow-x-auto rounded-xl bg-white p-4"><table class="w-full text-left text-sm">
            <tr class="text-brand"><th>Date</th><th>Details</th><th>Debit</th><th>Credit</th><th>Balance</th></tr>
            <tr><td></td><td>Brought forward</td><td></td><td></td><td>{{ number_format($opening, 2) }}</td></tr>
            @php $running = $opening; @endphp
            @foreach ($ledger as $l)
                @php $running += $l[2]; @endphp
                <tr class="border-t border-slate-100"><td>{{ $l[0] }}</td><td>{{ $l[3] }}</td><td>{{ $dr($l[2]) }}</td><td>{{ $cr($l[2]) }}</td><td>{{ number_format($running, 2) }}</td></tr>
            @endforeach
        </table><p class="text-xs">A negative balance is a credit balance.</p></div>
    @else
        <form wire:submit="save" class="space-y-2 rounded-xl bg-white p-4">
            <p class="text-sm">For an opening balance, put the other side to 3200 Opening balance equity.</p>
            @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
            <input type="date" wire:model="date" class="{{ $box }}"> <input wire:model="memo" placeholder="What is this for" class="{{ $box }}">
            @foreach ($entry as $i => $l)
                <div wire:key="e-{{ $i }}" class="flex flex-wrap gap-2">
                    <select wire:model="entry.{{ $i }}.code" class="{{ $box }}"><option value="">Account</option>@foreach ($accounts as $a) <option value="{{ $a->code }}">{{ $a->code }} {{ $a->name }}</option> @endforeach</select>
                    <input type="number" step="0.01" wire:model="entry.{{ $i }}.debit" placeholder="Debit" class="{{ $box }}">
                    <input type="number" step="0.01" wire:model="entry.{{ $i }}.credit" placeholder="Credit" class="{{ $box }}">
                </div>
            @endforeach
            <button type="button" wire:click="addLine" class="text-brand underline">+ Line</button>
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Post journal</button>
        </form>
        <div class="rounded-xl bg-white p-4 text-sm">
            @foreach ($journals as $j)
                <p class="flex justify-between border-b border-slate-100 py-1"><span>J{{ $j->id }} | {{ $j->dated_on }} | {{ $j->memo }}</span>
                    @if (! $j->reverses_id && ! $journals->contains('reverses_id', $j->id)) <button type="button" wire:click="reverse({{ $j->id }})" wire:confirm="Reverse this journal?" class="text-red-600 underline">Reverse</button> @endif</p>
            @endforeach
        </div>
    @endif
</div>
