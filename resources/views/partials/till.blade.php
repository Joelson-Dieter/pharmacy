<div wire:poll.5s class="rounded-lg border border-slate-200 p-2 text-sm">
    <p class="font-semibold text-brand">Payments received</p>
    @forelse (\Illuminate\Support\Facades\DB::table('till_payments')->whereNull('sale_id')->where('created_at', '>', now()->subDay())->whereNotIn('trans_id', \App\Models\Sale::whereNotNull('mpesa_code')->select('mpesa_code'))->orderByDesc('id')->limit(8)->get() as $p)
        <button type="button" wire:key="t-{{ $p->id }}" wire:click="usePayment({{ $p->id }})" class="flex w-full justify-between border-t border-slate-100 py-1 {{ $mpesa_code === $p->trans_id ? 'bg-green-100' : '' }}">
            <span>{{ \Illuminate\Support\Carbon::parse($p->created_at)->timezone('Africa/Nairobi')->format('H:i') }} {{ $p->trans_id }} {{ $p->name }}</span>
            <span>KES {{ number_format($p->amount, 2) }}</span>
        </button>
    @empty
        <p class="text-slate-500">No unused payments.</p>
    @endforelse
</div>
