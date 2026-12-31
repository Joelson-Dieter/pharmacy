@if ($fix_id)
    <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
        <form wire:submit="saveFix" class="w-full max-w-md space-y-3 rounded-xl bg-white p-6 shadow-xl">
            <h2 class="text-lg font-semibold text-brand">Correct received quantity</h2>
            @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
            <label class="block text-sm">Units that should have been received
                <input type="number" min="0" wire:model="fix_qty" class="w-full rounded-lg border border-slate-300 p-2">
            </label>
            <input wire:model="fix_reason" placeholder="Reason" class="w-full rounded-lg border border-slate-300 p-2">
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="closeFix" class="underline">Close</button>
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-brand px-4 py-2 text-white">Save correction</button>
            </div>
        </form>
    </div>
@endif
