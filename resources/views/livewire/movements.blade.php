<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Stock movements</h1>
    <div class="flex flex-wrap gap-2">
        <input wire:model.live.debounce.300ms="search" placeholder="Search product..." class="rounded-lg border border-slate-300 bg-white px-3 py-1">
        <select wire:model.live="type" class="rounded-lg border border-slate-300 bg-white px-3 py-1">
            <option value="">All types</option>
            @foreach (\App\Models\StockMovement::TYPES as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
        </select>
        <label>From <input type="date" wire:model.live="from" class="rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
        <label>To <input type="date" wire:model.live="to" class="rounded-lg border border-slate-300 bg-white px-2 py-1"></label>
    </div>
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr>
                @foreach (['Date', 'Product', 'Batch', 'Type', 'Change', 'Balance', 'By', 'Reason'] as $h) <th class="p-3">{{ $h }}</th> @endforeach
            </tr></thead>
            <tbody>
                @forelse ($movements as $m)
                    <tr wire:key="m-{{ $m->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $m->created_at->timezone('Africa/Nairobi')->format('d M Y H:i') }}</td>
                        <td class="p-3">{{ $m->batch->product->name }}</td>
                        <td class="p-3">{{ $m->batch->batch_no ?? '-' }}</td>
                        <td class="p-3">{{ \App\Models\StockMovement::TYPES[$m->type] ?? $m->type }}</td>
                        <td class="p-3 {{ $m->quantity < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td class="p-3">{{ $m->balance_after }}</td>
                        <td class="p-3">{{ $m->user?->name ?? '-' }}</td>
                        <td class="p-3">{{ $m->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-3">No movements found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $movements->links() }}
</div>
