<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Account totals</h1>
    <div class="flex flex-wrap gap-2">
        <input type="month" wire:model.live="month" class="rounded-lg border border-slate-300 bg-white p-2">
        @can('settings')
            <button type="button" wire:click="close" wire:confirm="Close all accounts for this month?" class="rounded-lg bg-brand px-4 py-2 text-white">Close month</button>
            <input wire:model="name" placeholder="New account name" class="rounded-lg border border-slate-300 bg-white p-2">
            <button type="button" wire:click="add" class="rounded-lg border border-brand px-4 py-2 text-brand">Add account</button>
        @endcan
    </div>
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr>@foreach (['Account', 'Deposits', 'Pharmacy money', 'Outside money', 'Total', 'Status'] as $h) <th class="p-3">{{ $h }}</th> @endforeach</tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr wire:key="a-{{ $r->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $r->name }}</td><td class="p-3">{{ $r->n }}</td>
                        <td class="p-3">{{ number_format($r->pharmacy, 2) }}</td><td class="p-3">{{ number_format($r->total - $r->pharmacy, 2) }}</td>
                        <td class="p-3 font-semibold">{{ number_format($r->total, 2) }}</td>
                        <td class="p-3">
                            {{ $r->closed ? 'Closed' : 'Open' }}
                            @can('settings')
                                <button type="button" wire:click="{{ $r->closed ? 'reopen' : 'close' }}({{ $r->id }})" wire:confirm="Are you sure?" class="ml-2 text-brand underline">{{ $r->closed ? 'Reopen' : 'Close' }}</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
                <tr class="border-t font-bold"><td class="p-3">All accounts</td><td class="p-3">{{ $rows->sum('n') }}</td><td class="p-3">{{ number_format($rows->sum('pharmacy'), 2) }}</td><td class="p-3">{{ number_format($rows->sum('total') - $rows->sum('pharmacy'), 2) }}</td><td class="p-3">{{ number_format($rows->sum('total'), 2) }}</td><td></td></tr>
            </tbody>
        </table>
    </div>
</div>
