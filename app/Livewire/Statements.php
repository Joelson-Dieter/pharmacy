<?php
namespace App\Livewire;

use App\Models\Batch;
use App\Services\{Audit, Ledger, PeriodLock};
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Statements extends Component
{
    public $tab = 'pl', $from, $to, $account = '1010', $statement = '', $ticked = [], $close_to = '';

    public function boot() { abort_unless(auth()->user()?->can('reports'), 403); }

    public function mount()
    {
        $this->to = Batch::today();
        $this->from = now('Africa/Nairobi')->startOfMonth()->toDateString();
    }

    public function updatedAccount() { $this->reset('ticked', 'statement'); }

    private function bankLines()
    {
        $seen = [];
        return Ledger::lines()->filter(fn ($l) => $l[1] === (string) $this->account && $l[0] <= $this->to)->map(function ($l) use (&$seen) {
            $base = implode('|', $l);
            $seen[$base] = ($seen[$base] ?? 0) + 1;
            return ['key' => sha1($base.$seen[$base]), 'date' => $l[0], 'amount' => $l[2], 'memo' => $l[3]];
        });
    }

    private function difference($lines, $done)
    {
        $cleared = $lines->filter(fn ($l) => $done->has($l['key']) || ! empty($this->ticked[$l['key']]))->sum('amount');
        return round((float) $this->statement - $cleared, 2);
    }

    private function done() { return DB::table('reconciled_lines')->where('account_code', $this->account)->pluck('line_key')->flip(); }

    public function reconcile()
    {
        $this->validate(['account' => 'required|exists:accounts,code', 'statement' => 'required|numeric', 'to' => 'required|date']);
        $lines = $this->bankLines(); $done = $this->done();
        if ($this->difference($lines, $done) != 0) return $this->addError('statement', 'The difference must be zero.');
        foreach ($lines as $l) {
            if (! empty($this->ticked[$l['key']]) && ! $done->has($l['key'])) {
                DB::table('reconciled_lines')->insert(['line_key' => $l['key'], 'account_code' => $this->account, 'statement_date' => $this->to, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        Audit::write('reconciled', "Account {$this->account} to {$this->to}, balance {$this->statement}");
        $this->reset('ticked', 'statement');
    }

    public function close($reopen = false)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        if (! $reopen) $this->validate(['close_to' => 'required|date|before:'.now('Africa/Nairobi')->startOfMonth()->toDateString()]);
        $date = $reopen ? null : $this->close_to;
        DB::table('period_locks')->insert(['closed_until' => $date, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        Audit::write($reopen ? 'books reopened' : 'books closed', (string) $date);
    }

    public function render()
    {
        \App\Services\Ledger::syncAccounts(); $accounts = DB::table('accounts')->orderBy('code')->get();
        $all = Ledger::lines()->filter(fn ($l) => $l[0] <= $this->to);
        $period = $all->filter(fn ($l) => $l[0] >= $this->from);
        $sum = fn ($lines) => $lines->groupBy(1)->map(fn ($g) => round($g->sum(2), 2));
        $types = $accounts->pluck('type', 'code');
        $cash = $all->filter(fn ($l) => in_array(substr($l[1], 0, 4), ['1000', '1010', '1020']));
        $label = function ($memo) {
            foreach (['Sale' => 'Sales and refunds', 'Customer payment' => 'Customer repayments', 'Supplier payment' => 'Paid to suppliers', 'Expense payment' => 'Expenses paid', 'Shift' => 'Cash short or over', 'Journal' => 'Journals'] as $start => $name) {
                if (str_starts_with($memo, $start)) return $name;
            }
            return str_starts_with($memo, 'Deposit') ? $memo : 'Other drawer payments';
        };
        $bank = $this->tab === 'reconcile' ? $this->bankLines() : collect();
        $done = $this->done();

        return view('livewire.statements', [
            'accounts' => $accounts, 'period' => $sum($period), 'balances' => $sum($all),
            'earnings' => -$all->filter(fn ($l) => in_array($types[$l[1]] ?? '', ['income', 'expense']))->sum(2),
            'opening' => $cash->filter(fn ($l) => $l[0] < $this->from)->sum(2),
            'flows' => $cash->filter(fn ($l) => $l[0] >= $this->from)->groupBy(fn ($l) => $label($l[3]))->map(fn ($g) => round($g->sum(2), 2))->filter(),
            'open' => $bank->reject(fn ($l) => $done->has($l['key'])),
            'difference' => $this->tab === 'reconcile' ? $this->difference($bank, $done) : 0,
            'closed' => PeriodLock::until(),
        ]);
    }
}

