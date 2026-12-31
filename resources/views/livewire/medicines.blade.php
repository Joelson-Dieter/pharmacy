<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold text-brand">Medicines</h1>
        <button type="button" wire:click="create" class="rounded-lg bg-brand px-4 py-2 text-white">Add medicine</button>
    </div>

    @if ($message)
        <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p>
    @endif

    <input wire:model.live.debounce.300ms="search" placeholder="Search by generic name..."
           class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2">

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white">
                <tr>
                    <th class="p-3">Name</th><th class="p-3">Form</th><th class="p-3">Strength</th>
                    <th class="p-3">Category</th><th class="p-3">Rx</th><th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($medicines as $medicine)
                    <tr wire:key="medicine-{{ $medicine->id }}" class="border-t border-slate-100">
                        <td class="p-3">{{ $medicine->generic_name }}</td>
                        <td class="p-3">{{ $medicine->dosage_form }}</td>
                        <td class="p-3">{{ $medicine->strength }}</td>
                        <td class="p-3">{{ $medicine->category->name }}</td>
                        <td class="p-3">{{ $medicine->prescription_only ? 'Yes' : 'No' }}</td>
                        <td class="p-3">
                            <button type="button" wire:click="edit({{ $medicine->id }})"
                                    class="rounded-lg border border-brand px-3 py-1 text-brand">Edit</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-3">No medicines found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $medicines->links() }}

    @if ($showForm)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
            <form wire:submit="save" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-brand">{{ $editingId ? 'Edit medicine' : 'Add medicine' }}</h2>

                @foreach ($errors->all() as $error)
                    <p class="text-sm text-red-600">{{ $error }}</p>
                @endforeach

                <select wire:model="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <input wire:model="new_category" wire:keydown.enter.prevent="addCategory" placeholder="New category (if not listed)" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2">
                    <button type="button" wire:click="addCategory" class="rounded-lg border border-brand px-3 text-brand">Add category</button>
                </div>
                <input wire:model="generic_name" placeholder="Generic name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="dosage_form" placeholder="Dosage form" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="strength" placeholder="Strength" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="prescription_only"> Prescription only</label>

                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancel" class="px-3 underline">Cancel</button>
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">{{ $editingId ? 'Update' : 'Save' }}</button>
                </div>
            </form>
        </div>
    @endif
</div>

