<table style="width:100%;border-collapse:collapse;text-align:left">
    <tr><th>Date</th><th>Batch</th><th>Details</th><th>In</th><th>Out</th><th>Balance</th><th>By</th><th>Countersigned</th></tr>
    @foreach ($entries as $m)
        <tr style="border-top:1px solid #ccc">
            <td>{{ $m->created_at->timezone('Africa/Nairobi')->format('d M Y H:i') }}</td>
            <td>{{ $m->batch->batch_no }}</td>
            <td>{{ \App\Models\StockMovement::TYPES[$m->type] ?? $m->type }}: {{ $m->details }}</td>
            <td>{{ $m->quantity > 0 ? $m->quantity : '' }}</td>
            <td>{{ $m->quantity < 0 ? -$m->quantity : '' }}</td>
            <td><b>{{ $m->balance }}</b></td>
            <td>{{ $m->user?->name }}</td>
            <td>
                {{ $m->witness }}
                @if (! $m->witness && ($buttons ?? false) && $m->user_id !== auth()->id())
                    <button type="button" wire:click="sign({{ $m->id }})" wire:confirm="Countersign this entry?" style="text-decoration:underline">Sign</button>
                @endif
            </td>
        </tr>
    @endforeach
</table>
