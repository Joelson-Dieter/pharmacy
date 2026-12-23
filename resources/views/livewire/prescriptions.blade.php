<div class="space-y-4">
    <div class="flex justify-between">
        <h1 class="text-2xl font-semibold text-brand">Prescriptions</h1>
        <button type="button" wire:click="create" class="rounded-lg bg-brand px-4 py-2 text-white">New prescription</button>
    </div>
    <input wire:model.live.debounce.300ms="search" placeholder="Patient name or phone..." class="rounded-lg border border-slate-300 bg-white p-2">

    @foreach ($list as $rx)
        <div wire:key="rx-{{ $rx->id }}" class="rounded-xl bg-white p-4 text-sm shadow-sm">
            <p class="font-semibold">RX-{{ $rx->id }} | {{ $rx->patient }} {{ $rx->phone }} | {{ $rx->prescriber }} | {{ $rx->written_on }}</p>
            @if ($rx->allergies) <p class="text-red-600">Allergies: {{ $rx->allergies }}</p> @endif
            @foreach ($rx->items as $i)
                <p>{{ $i->product->name }}: {{ $i->dispensed }} of {{ $i->quantity * (1 + $i->refills) }} dispensed. {{ $i->instructions }}</p>
            @endforeach
            <div class="mt-2 flex gap-4 text-brand underline">
                @if ($rx->items->sum(fn ($i) => $i->due())) <a href="{{ route('sales', ['rx' => $rx->id]) }}">Dispense</a> @else <span>Completed</span> @endif
                <a href="{{ route('labels', $rx->id) }}" target="_blank">Print labels</a>
            </div>
        </div>
    @endforeach

    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="max-h-full w-full max-w-xl space-y-2 overflow-y-auto rounded-xl bg-white p-6">
                <h2 class="text-lg font-semibold text-brand">New prescription</h2>
                @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
                <label class="block text-sm">Patient
                    <select wire:model="form.patient_id" class="w-full rounded-lg border border-slate-300 p-2">
                        <option value="">Choose patient</option>
                        @foreach (\App\Models\Patient::orderBy('name')->get() as $p) <option value="{{ $p->id }}">{{ $p->name }} {{ $p->phone }}</option> @endforeach
                    </select>
                </label>
                <a href="{{ route('patients') }}" class="text-sm text-brand underline">Register a new patient</a>
                @foreach (['prescriber' => 'Prescriber', 'facility' => 'Clinic or hospital', 'written_on' => 'Date written'] as $f => $label)
                    <label class="block text-sm">{{ $label }} <input type="{{ $f === 'written_on' ? 'date' : 'text' }}" wire:model="form.{{ $f }}" class="w-full rounded-lg border border-slate-300 p-2"></label>
                @endforeach
                @foreach ($lines as $n => $line)
                    <div wire:key="l-{{ $n }}" class="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 p-2">
                        <select wire:model="lines.{{ $n }}.product_id" class="col-span-2 rounded-lg border border-slate-300 p-2">
                            <option value="">Medicine</option>
                            @foreach ($products as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach
                        </select>
                        <label class="text-sm">Quantity per fill <input type="number" wire:model="lines.{{ $n }}.quantity" class="w-full rounded-lg border border-slate-300 p-2"></label>
                        <label class="text-sm">Refills <input type="number" wire:model="lines.{{ $n }}.refills" class="w-full rounded-lg border border-slate-300 p-2"></label>
                        <input wire:model="lines.{{ $n }}.instructions" placeholder="e.g. 1 tablet 3 times a day for 5 days" class="col-span-2 rounded-lg border border-slate-300 p-2">
                    </div>
                @endforeach
                <button type="button" wire:click="addLine" class="text-brand underline">+ Add medicine</button>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="$set('showForm', false)" class="underline">Close</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>

