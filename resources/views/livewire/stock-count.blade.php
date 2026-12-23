<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Stock count and reconciliation</h1>
    <p class="text-sm">Enter what you physically count. Leave blank anything you have not counted.</p>
    @if ($message) <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p> @endif
    @foreach ($errors->all() as $error) <p class="text-sm text-red-600">{{ $error }}</p> @endforeach

    <form wire:submit="save" class="space-y-3">
        <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand text-white"><tr>
                    @foreach (['Product', 'Batch', 'Expires', 'System', 'Counted'] as $h) <th class="p-3">{{ $h }}</th> @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($batches as $batch)
                        <tr wire:key="c-{{ $batch->id }}" class="border-t border-slate-100">
                            <td class="p-3">{{ $batch->product->name }}</td>
                            <td class="p-3">{{ $batch->batch_no ?? '-' }}</td>
                            <td class="p-3">{{ $batch->expires_on?->format('d M Y') ?? '-' }}</td>
                            <td class="p-3">{{ $expected[$batch->id] }}</td>
                            <td class="p-3"><input type="number" min="0" wire:model="counted.{{ $batch->id }}" class="w-28 rounded-lg border border-slate-300 px-2 py-1"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <input wire:model="note" placeholder="Note (required if there are differences)" class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2">
        <button type="submit" wire:confirm="Save this count and update stock?" class="rounded-lg bg-brand px-4 py-2 text-white">Save count</button>
    </form>

    <h2 class="text-lg font-semibold text-brand">Last 20 counted items</h2>
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr>
                @foreach (['Date', 'Product', 'System', 'Counted', 'Difference', 'Value (cost)', 'By', 'Note'] as $h) <th class="p-3">{{ $h }}</th> @endforeach
            </tr></thead>
            <tbody>
                @foreach ($history as $m)
                    <tr wire:key="h-{{ $m->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $m->created_at->timezone('Africa/Nairobi')->format('d M H:i') }}</td>
                        <td class="p-3">{{ $m->batch->product->name }}</td>
                        <td class="p-3">{{ $m->balance_after - $m->quantity }}</td>
                        <td class="p-3">{{ $m->balance_after }}</td>
                        <td class="p-3 {{ $m->quantity < 0 ? 'text-red-600' : '' }}">{{ $m->quantity }}</td>
                        <td class="p-3">{{ number_format($m->quantity * $m->batch->unit_cost, 2) }}</td>
                        <td class="p-3">{{ $m->user?->name }}</td>
                        <td class="p-3">{{ $m->reason }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
