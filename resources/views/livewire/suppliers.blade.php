<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-brand">Suppliers</h1>
        <button type="button" wire:click="create" class="rounded-lg bg-brand px-4 py-2 text-white">Add supplier</button>
    </div>
    <div class="rounded-xl bg-white shadow-sm">
        @forelse ($suppliers as $supplier)
            <div wire:key="s-{{ $supplier->id }}" class="flex items-center justify-between border-b border-slate-100 p-3">
                <span>{{ $supplier->name }} {{ $supplier->phone }}</span>
                <button type="button" wire:click="edit({{ $supplier->id }})" class="rounded-lg border border-brand px-3 py-1 text-brand">Edit</button>
            </div>
        @empty
            <p class="p-3">No suppliers yet.</p>
        @endforelse
    </div>
    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-brand">{{ $editingId ? 'Edit supplier' : 'Add supplier' }}</h2>
                @foreach ($errors->all() as $error)
                    <p class="text-sm text-red-600">{{ $error }}</p>
                @endforeach
                <input wire:model="name" placeholder="Name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="phone" placeholder="Phone" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancel" class="px-3 underline">Cancel</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>
