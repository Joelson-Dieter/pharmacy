<?php
namespace App\Livewire;

use App\Models\Batch;
use App\Services\Ledger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Accounting extends Component
{
    public $tab = 'trial', $from, $to, $account = '1000';
    public $date, $memo = '', $entry = [];

    public function boot() { abort_unless(auth()->user()?->can('reports'), 403); }

    public function mount()
    {
        $this->to = $this->date = Batch::today();
        $this->from = now('Africa/Nairobi')->startOfMonth()->toDateString();
        $this->blank();
    }

    private function blank() { $this->entry = array_fill(0, 2, ['code' => '', 'debit' => '', 'credit' => '']); }
    public function addLine() { $this->entry[] = ['code' => '', 'debit' => '', 'credit' => '']; }

    public function save()
    {
        $this->validate(['date' => 'required|date|before_or_equal:'.Batch::today(), 'memo' => 'required|max:200',
            'entry.*.code' => 'required|exists:accounts,code', 'entry.*.debit' => 'nullable|numeric|min:0', 'entry.*.credit' => 'nullable|numeric|min:0']);
        $debit = 0; $credit = 0;
        foreach ($this->entry as $l) {
            $d = (int) round((float) $l['debit'] * 100); $c = (int) round((float) $l['credit'] * 100);
            if (($d > 0) === ($c > 0)) throw ValidationException::withMessages(['entry' => 'Each line needs a debit or a credit, not both.']);
            $debit += $d; $credit += $c;
        }
        \App\Services\PeriodLock::check($this->date, 'date'); if ($debit !== $credit) throw ValidationException::withMessages(['entry' => 'Debits and credits must be equal.']);
        DB::transaction(function () {
            $id = DB::table('journals')->insertGetId(['dated_on' => $this->date, 'memo' => $this->memo, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            foreach ($this->entry as $l) DB::table('journal_lines')->insert(['journal_id' => $id, 'account_code' => $l['code'], 'debit' => (float) $l['debit'], 'credit' => (float) $l['credit']]);
        });
        $this->reset('memo');
        $this->blank();
    }

    public function reverse($id)
    {
        $j = DB::table('journals')->find($id);
        if (! $j || $j->reverses_id || DB::table('journals')->where('reverses_id', $id)->exists()) return;
        DB::transaction(function () use ($j) {
            $new = DB::table('journals')->insertGetId(['dated_on' => Batch::today(), 'memo' => "Reversal of J{$j->id}", 'reverses_id' => $j->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            foreach (DB::table('journal_lines')->where('journal_id', $j->id)->get() as $l) DB::table('journal_lines')->insert(['journal_id' => $new, 'account_code' => $l->account_code, 'debit' => $l->credit, 'credit' => $l->debit]);
        });
    }

    public function render()
    {
        $lines = Ledger::lines()->filter(fn ($l) => $l[0] <= $this->to);
        $mine = $lines->filter(fn ($l) => $l[1] === (string) $this->account);
        return view('livewire.accounting', [
            'accounts' => DB::table('accounts')->orderBy('code')->get(),
            'balances' => $lines->groupBy(1)->map(fn ($g) => round($g->sum(2), 2)),
            'opening' => $mine->filter(fn ($l) => $l[0] < $this->from)->sum(2),
            'ledger' => $mine->filter(fn ($l) => $l[0] >= $this->from),
            'journals' => DB::table('journals')->orderByDesc('id')->limit(30)->get(),
        ]);
    }
}

