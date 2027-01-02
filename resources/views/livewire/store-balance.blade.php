<div class="space-y-3 rounded-xl border-l-4 border-brand bg-white p-4 shadow-sm">
    <p class="text-sm text-slate-500">Store balance</p>
    <p class="text-3xl font-bold text-brand">KES {{ number_format($balance, 2) }}</p>
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
    <form wire:submit="save" class="flex flex-wrap gap-2">
        <select wire:model="type" class="rounded-lg border border-slate-300 p-2"><option value="float">Move to float</option><option value="add">Add to store</option></select>
        <input type="number" step="0.01" wire:model="amount" placeholder="Amount" class="rounded-lg border border-slate-300 p-2">
        <input wire:model="note" placeholder="Note" class="rounded-lg border border-slate-300 p-2">
        <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
    </form>
    <table class="w-full text-left text-sm">
        <tr class="text-brand"><th>Date</th><th>Movement</th><th>Amount</th><th>Store balance</th><th>Note</th></tr>
        @foreach ($entries as $x)
            <tr wire:key="s-{{ $x->id }}" class="border-t border-slate-100">
                <td>{{ \Illuminate\Support\Carbon::parse($x->created_at)->timezone('Africa/Nairobi')->format('d M H:i') }}</td>
                <td>{{ $x->type === 'add' ? 'Added to store' : 'Moved to float' }}</td>
                <td class="{{ $x->type === 'add' ? 'text-green-700' : 'text-red-600' }}">{{ $x->type === 'add' ? '+' : '-' }}{{ number_format($x->amount, 2) }}</td>
                <td>{{ number_format($x->balance, 2) }}</td>
                <td>{{ $x->note }}</td>
            </tr>
        @endforeach
    </table>
    <button type="button" wire:click="cancelLast" wire:confirm="Cancel the latest store entry?" class="text-sm text-red-600 underline">Cancel latest entry</button>
</div>
