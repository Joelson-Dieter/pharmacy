<div class="space-y-4">
    <div class="flex justify-between">
        <h1 class="text-2xl font-semibold text-brand">Suppliers</h1>
        <button type="button" wire:click="edit" class="rounded-lg bg-brand px-4 py-2 text-white">Add supplier</button>
    </div>
    <div class="rounded-xl bg-white p-4 text-sm">
        @foreach ($suppliers as $s)
            <div wire:key="s-{{ $s->id }}" class="flex flex-wrap gap-3 border-b border-slate-100 py-2">
                <span class="flex-1">{{ $s->name }} | {{ $s->contact_person }} | {{ $s->phone }} | {{ $s->email }} | {{ $s->payment_terms }}</span>
                <button type="button" wire:click="edit({{ $s->id }})" class="text-brand underline">Edit</button>
            </div>
        @endforeach
    </div>
    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="max-h-full w-full max-w-md space-y-2 overflow-y-auto rounded-xl bg-white p-6">
                @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
                @foreach (\App\Livewire\Suppliers::FIELDS as $f => $label)
                    <label class="block text-sm">{{ $label }} <input wire:model="form.{{ $f }}" class="w-full rounded-lg border border-slate-300 p-2"></label>
                @endforeach
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="$set('showForm', false)" class="underline">Close</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>
