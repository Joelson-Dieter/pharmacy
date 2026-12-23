<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Dispensing</h1>
    <div class="flex flex-wrap gap-2">
        @foreach (['waiting' => 'Waiting ('.$waiting->count().')', 'history' => 'History'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" class="rounded-lg border border-brand px-3 py-1 {{ $tab === $key ? 'bg-brand text-white' : 'text-brand' }}">{{ $label }}</button>
        @endforeach
        <input wire:model.live.debounce.300ms="search" placeholder="Patient name or phone..." class="rounded-lg border border-slate-300 bg-white px-3 py-1">
        <a href="{{ route('prescriptions') }}" class="ml-auto text-brand underline">New prescription</a>
    </div>

    @if ($tab === 'waiting')
        @forelse ($waiting as $rx)
            <div wire:key="w-{{ $rx->id }}" class="rounded-xl bg-white p-4 text-sm shadow-sm">
                <p class="font-semibold">RX-{{ $rx->id }} | {{ $rx->patient }} | {{ $rx->prescriber }} | {{ $rx->written_on }}</p>
                @if ($rx->allergies) <p class="font-bold text-red-600">Allergies: {{ $rx->allergies }}</p> @endif
                @foreach ($rx->items as $i)
                    @continue(! $i->due())
                    <p>{{ $i->product->name }}: {{ $i->due() }} due |
                        <span class="{{ $i->product->stock >= $i->due() ? 'text-green-700' : 'text-red-600' }}">{{ (int) $i->product->stock }} in stock</span> | {{ $i->instructions }}</p>
                @endforeach
                <a href="{{ route('sales', ['rx' => $rx->id]) }}" class="mt-2 inline-block rounded-lg bg-brand px-4 py-1 text-white">Dispense</a>
            </div>
        @empty
            <p class="rounded-xl bg-white p-4">Nothing waiting.</p>
        @endforelse
    @else
        <div class="rounded-xl bg-white p-4 text-sm">
            @forelse ($history as $sale)
                <div wire:key="h-{{ $sale->id }}" class="border-b border-slate-100 py-2">
                    <p class="font-semibold">{{ $sale->created_at->timezone('Africa/Nairobi')->format('d M Y H:i') }} | {{ $patients[$sale->prescription_id]->patient }} | RX-{{ $sale->prescription_id }} | By {{ $sale->user->name }}</p>
                    <p>{{ $sale->items->map(fn ($i) => $i->product->name.' x '.$i->quantity)->join(', ') }}</p>
                    <p>Counselling: {{ $sale->counselled ? 'Given' : 'Not recorded' }} |
                        <a href="{{ route('receipt', $sale->id) }}" target="_blank" class="text-brand underline">Receipt</a> |
                        <a href="{{ route('dispense-labels', $sale->id) }}" target="_blank" class="text-brand underline">Labels</a></p>
                </div>
            @empty
                <p>Nothing dispensed yet.</p>
            @endforelse
        </div>
    @endif
</div>
