<div class="space-y-2">
    <div class="flex gap-2">
        <input wire:model="phone" placeholder="Customer phone 07..." class="flex-1 rounded-lg border border-slate-300 p-2">
        <button type="button" wire:click="sendPrompt" wire:loading.attr="disabled" class="rounded-lg border border-brand px-3 text-brand">Send prompt</button>
        @if ($stk_id) <button type="button" wire:click="checkPrompt" wire:loading.attr="disabled" class="rounded-lg bg-brand px-3 text-white">Check</button> @endif
    </div>
    @if ($stk_message) <p class="text-sm font-semibold">{{ $stk_message }}</p> @endif
</div>

@if ($stk_id && ! $mpesa_code && \Illuminate\Support\Facades\DB::table('mpesa_requests')->where('id', $stk_id)->where('status', '!=', 'failed')->where('created_at', '>', now()->subMinutes(2))->exists())
    <p wire:poll.3s="autoCheck" class="text-sm text-slate-500">Waiting for M-Pesa confirmation...</p>
@endif
