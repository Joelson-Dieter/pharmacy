<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Audit log</h1>
    <input wire:model.live.debounce.300ms="search" placeholder="Search user or keyword..." class="rounded-lg border border-slate-300 bg-white p-2">
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand text-white"><tr><th class="p-3">Date and time</th><th class="p-3">User</th><th class="p-3">What happened</th><th class="p-3">IP address</th></tr></thead>
            <tbody>
                @forelse ($logs as $l)
                    <tr wire:key="a-{{ $l->id }}" class="border-t border-slate-100">
                        <td class="whitespace-nowrap p-3">{{ \Illuminate\Support\Carbon::parse($l->created_at)->timezone('Africa/Nairobi')->format('d M Y H:i') }}</td>
                        <td class="p-3">{{ $l->user }}</td>
                        <td class="p-3 break-words">{{ \App\Services\AuditText::describe($l->action, $l->details) }}</td>
                        <td class="p-3">{{ $l->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-3">No entries found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
