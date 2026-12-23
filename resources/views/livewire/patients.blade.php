<div class="space-y-4">
    <div class="flex justify-between">
        <h1 class="text-2xl font-semibold text-brand">Patients</h1>
        <button type="button" wire:click="edit" class="rounded-lg bg-brand px-4 py-2 text-white">Add patient</button>
    </div>
    <input wire:model.live.debounce.300ms="search" placeholder="Name, phone or ID number..." class="rounded-lg border border-slate-300 bg-white p-2">
    <div class="rounded-xl bg-white p-4 text-sm">
        @foreach ($patients as $p)
            <div wire:key="p-{{ $p->id }}" class="flex flex-wrap gap-3 border-b border-slate-100 py-2">
                <span class="flex-1">{{ $p->name }} | {{ $p->phone }} {{ $p->age() }} @if ($p->allergies) <b class="text-red-600">Allergies: {{ $p->allergies }}</b> @endif</span>
                <button type="button" wire:click="$set('viewId', {{ $p->id }})" class="text-brand underline">History</button>
                <button type="button" wire:click="edit({{ $p->id }})" class="text-brand underline">Edit</button>
                <a href="{{ route('prescriptions', ['patient' => $p->id]) }}" class="text-brand underline">New prescription</a>
            </div>
        @endforeach
    </div>
    @if ($selected)
        <div class="rounded-xl bg-white p-4 text-sm">
            <h2 class="font-semibold text-brand">{{ $selected->name }}: {{ $selected->conditions }}</h2>
            @foreach ($selected->prescriptions->sortByDesc('id') as $rx)
                <p class="border-b border-slate-100 py-1">RX-{{ $rx->id }} | {{ $rx->written_on }} | {{ $rx->prescriber }} | {{ $rx->items->map(fn ($i) => $i->product->name.' ('.$i->dispensed.' dispensed)')->join(', ') }}</p>
            @endforeach
        </div>
    @endif
    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="max-h-full w-full max-w-md space-y-2 overflow-y-auto rounded-xl bg-white p-6">
                <h2 class="text-lg font-semibold text-brand">{{ $editingId ? 'Edit patient' : 'Add patient' }}</h2>
                @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
                @foreach (\App\Livewire\Patients::FIELDS as $f => $label)
                    <label class="block text-sm">{{ $label }}
                        @if ($f === 'gender')
                            <select wire:model="form.gender" class="w-full rounded-lg border border-slate-300 p-2"><option value="">Choose</option><option>Female</option><option>Male</option></select>
                        @else
                            <input type="{{ $f === 'dob' ? 'date' : 'text' }}" wire:model="form.{{ $f }}" class="w-full rounded-lg border border-slate-300 p-2">
                        @endif
                    </label>
                @endforeach
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="$set('showForm', false)" class="underline">Close</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>
