<?php
namespace App\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Banking extends Component
{
    public $tab = 'deposits', $message = '';
    public $from, $to, $source_filter = '', $account_filter = '';
    public $source_id = '', $account_id = '', $amount = '', $deposited_on, $reference = '', $note = '', $from_drawer = false, $reason = '';
    public $opening = '', $counted = '', $close_note = '', $out_type = 'expense', $out_amount = '', $out_note = '';
    public $new_source = '', $new_account = '';

    public function boot() { abort_unless(auth()->user()?->can('banking'), 403); }

    public function mount()
    {
        $today = now('Africa/Nairobi');
        $this->to = $this->deposited_on = $today->toDateString();
        $this->from = $today->startOfMonth()->toDateString();
    }

    private function fail($k, $m) { throw ValidationException::withMessages([$k => $m]); }
    private function shift() { return DB::table('shifts')->whereNull('closed_at')->lockForUpdate()->first(); }

    private function expected($s)
    {
        $q = fn ($t) => DB::table($t)->where('created_at', '>=', $s->opened_at);
        return round($s->opening + $q('sales')->sum('cash')
            + $q('repayments')->where('method', 'cash')->sum('amount')
            - $q('supplier_payments')->where('method', 'cash')->sum('amount')
            - $q('cash_outs')->sum('amount')
            - $q('deposits')->where('from_drawer', true)->whereNull('reversed_at')->sum('amount'), 2);
    }

    public function deposit()
    {
        $data = $this->validate([
            'source_id' => 'required|exists:money_sources,id',
            'account_id' => 'required|exists:money_accounts,id',
            'amount' => 'required|numeric|min:1|max:999999999',
            'deposited_on' => 'required|date|before_or_equal:'.now('Africa/Nairobi')->toDateString(),
            'reference' => 'nullable|max:100',
            'note' => 'nullable|max:255',
        ]);
        \App\Services\PeriodLock::check($this->deposited_on, 'deposited_on'); \App\Livewire\AccountTotals::check($this->account_id, $this->deposited_on, 'account_id'); DB::transaction(function () use ($data) {
            $pharmacy = (bool) DB::table('money_sources')->where('id', $this->source_id)->value('is_pharmacy');
            $drawer = $pharmacy && $this->from_drawer;
            if ($drawer) {
                $s = $this->shift() ?? $this->fail('from_drawer', 'Open a shift first.');
                if ($this->amount > $this->expected($s)) $this->fail('amount', 'More than the cash in the drawer.');
            }
            DB::table('deposits')->insert($data + ['user_id' => auth()->id(), 'is_pharmacy' => $pharmacy,
                'from_drawer' => $drawer, 'created_at' => now(), 'updated_at' => now()]);
        });
        $this->reset('source_id', 'account_id', 'amount', 'reference', 'note', 'from_drawer');
        $this->message = 'Deposit recorded.';
    }

    public function confirm($id)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        DB::table('deposits')->where('id', $id)->whereNull('reversed_at')->update(['confirmed_at' => now()]);
    }

    public function reverse($id)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $this->validate(['reason' => 'required|max:255']); $old = DB::table('deposits')->find($id); \App\Livewire\AccountTotals::check($old?->account_id, $old?->deposited_on, 'reason'); \App\Services\PeriodLock::check(DB::table('deposits')->where('id', $id)->value('deposited_on'), 'reason');
        DB::table('deposits')->where('id', $id)->whereNull('reversed_at')->update(['reversed_at' => now(), 'reverse_reason' => $this->reason]);
        $this->reset('reason');
    }

    public function openShift()
    {
        $this->validate(['opening' => 'required|numeric|min:0']);
        DB::transaction(fn () => $this->shift() ?: DB::table('shifts')->insert(['user_id' => auth()->id(), 'opening' => $this->opening, 'opened_at' => now()]));
        $this->reset('opening');
    }

    public function closeShift()
    {
        $this->validate(['counted' => 'required|numeric|min:0', 'close_note' => 'nullable|max:255']);
        DB::transaction(function () {
            if (! $s = $this->shift()) return;
            $expected = $this->expected($s);
            if (round($this->counted - $expected, 2) != 0 && ! $this->close_note) $this->fail('close_note', 'Explain the shortage or excess.');
            DB::table('shifts')->where('id', $s->id)->update(['expected' => $expected, 'counted' => $this->counted, 'note' => $this->close_note, 'closed_at' => now()]);
        });
        $this->reset('counted', 'close_note');
    }

    public function cashOut()
    {
        $this->validate(['out_type' => 'required|in:expense,withdrawal', 'out_amount' => 'required|numeric|min:1', 'out_note' => 'required|max:255']);
        DB::transaction(function () {
            $s = $this->shift() ?? $this->fail('out_amount', 'Open a shift first.');
            if ($this->out_amount > $this->expected($s)) $this->fail('out_amount', 'More than the cash in the drawer.');
            DB::table('cash_outs')->insert(['user_id' => auth()->id(), 'type' => $this->out_type, 'amount' => $this->out_amount, 'note' => $this->out_note, 'created_at' => now(), 'updated_at' => now()]);
        });
        $this->reset('out_amount', 'out_note');
    }

    public function addName($type)
    {
        abort_unless(auth()->user()->can('settings') && in_array($type, ['source', 'account']), 403);
        $this->validate(["new_$type" => "required|max:100|unique:money_{$type}s,name"]);
        DB::table("money_{$type}s")->insert(['name' => $this->{"new_$type"}]);
        $this->reset("new_$type");
    }

    private function rows()
    {
        return DB::table('deposits as d')
            ->join('money_sources as s', 's.id', '=', 'd.source_id')->join('money_accounts as a', 'a.id', '=', 'd.account_id')
            ->join('users as u', 'u.id', '=', 'd.user_id')
            ->whereBetween('d.deposited_on', [$this->from, $this->to])
            ->when($this->source_filter, fn ($q) => $q->where('d.source_id', $this->source_filter))
            ->when($this->account_filter, fn ($q) => $q->where('d.account_id', $this->account_filter))
            ->orderByDesc('d.id')->get(['d.*', 's.name as source', 'a.name as account', 'u.name as by']);
    }

    public function export()
    {
        $rows = $this->rows();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Category', 'Source', 'Account', 'Amount', 'Reference', 'By', 'Status'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, [$r->deposited_on, $r->is_pharmacy ? 'Pharmacy' : 'NOT PHARMACY INCOME', \App\Services\Audit::cell($r->source), \App\Services\Audit::cell($r->account), $r->amount,
                    \App\Services\Audit::cell($r->reference), \App\Services\Audit::cell($r->by), $r->reversed_at ? 'Reversed' : ($r->confirmed_at ? 'Confirmed' : 'Pending')], ',', '"', '');
            }
        }, 'deposits.csv');
    }

    public function render()
    {
        $s = DB::table('shifts')->whereNull('closed_at')->first();
        return view('livewire.banking', [
            'rows' => $this->rows(), 'shift' => $s, 'drawer' => $s ? $this->expected($s) : 0,
            'sources' => DB::table('money_sources')->get(), 'accounts' => DB::table('money_accounts')->get(),
            'closed' => DB::table('shifts')->whereNotNull('closed_at')->latest('id')->limit(10)->get(),
        ]);
    }
}




