<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Audit log</h1>
    <input wire:model.live.debounce.300ms="search" placeholder="User, action or detail..." class="rounded-lg border border-slate-300 bg-white p-2">
    <div class="overflow-x-auto rounded-xl bg-white p-3 text-xs">
        @foreach ($logs as $l)
            <p class="border-b border-slate-100 py-1 break-all">{{ \Illuminate\Support\Carbon::parse($l->created_at)->timezone('Africa/Nairobi')->format('d M Y H:i') }} | {{ $l->user }} | <b>{{ $l->action }}</b> | {{ $l->ip }} | {{ $l->details }}</p>
        @endforeach
    </div>
    {{ $logs->links() }}
</div>
