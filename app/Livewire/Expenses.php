<?php
namespace App\Livewire;

use App\Models\Batch;
use App\Services\Figures;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Expenses extends Component
{
    const CATEGORIES = ['Rent', 'Salaries', 'Electricity', 'Water', 'Internet and phone', 'Transport', 'Licences', 'Repairs', 'Bank and M-Pesa charges', 'Other'];

    public $tab = 'register', $from, $to, $payId = null;
    public $category = '', $payee = '', $note = '', $amount = '', $date = '', $frequency = 'monthly';
    public $pay_amount = '', $method = 'bank', $reference = '', $paid_on = '', $from_drawer = false;

    public function boot() { abort_unless(auth()->user()?->can('reports'), 403); }

    public function mount()
    {
        Figures::generateRecurring();
        $this->to = $this->date = $this->paid_on = Batch::today();
        $this->from = now('Africa/Nairobi')->startOfMonth()->toDateString();
    }

    private function fail($k, $m) { throw ValidationException::withMessages([$k => $m]); }

    public function save()
    {
        $recurring = $this->tab === 'recurring';
        $this->validate([
            'category' => 'required|in:'.implode(',', self::CATEGORIES),
            'payee' => 'required|max:150', 'note' => 'nullable|max:255',
            'amount' => 'required|numeric|min:1|max:999999999',
            'date' => 'required|date'.($recurring ? '|after_or_equal:'.now()->subYear()->toDateString() : ''),
            'frequency' => 'required|in:weekly,monthly,quarterly,yearly',
        ]);
        \App\Services\PeriodLock::check($this->date, 'date'); $base = ['category' => $this->category, 'payee' => $this->payee, 'amount' => $this->amount];

        if ($recurring) {
            DB::table('recurring_expenses')->insert($base + ['frequency' => $this->frequency, 'starts_on' => $this->date]);
            Figures::generateRecurring();
        } else {
            DB::table('expenses')->insert($base + ['note' => $this->note, 'incurred_on' => $this->date, 'due_on' => $this->date, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->reset('category', 'payee', 'note', 'amount');
    }

    public function toggle($id)
    {
        $r = DB::table('recurring_expenses')->find($id);
        $update = ['active' => ! $r->active];
        if (! $r->active) {
            // resume from today without back-filling the paused period
            $n = $r->generated;
            while (Figures::nextDate($r->starts_on, $r->frequency, $n) < Batch::today()) $n++;
            $update['generated'] = $n;
        }
        DB::table('recurring_expenses')->where('id', $id)->update($update);
    }

    public function void($id)
    {
        \App\Services\PeriodLock::check(DB::table('expenses')->where('id', $id)->value('incurred_on'), 'category'); DB::table('expenses')->where('id', $id)->where('paid', 0)->update(['voided_at' => now()]);
    }

    public function pay()
    {
        $this->validate([
            'pay_amount' => 'required|numeric|min:1',
            'method' => 'required|in:cash,mpesa,bank,cheque',
            'reference' => 'required_unless:method,cash|max:60',
            'paid_on' => 'required|date|before_or_equal:'.Batch::today(),
        ]);

        DB::transaction(function () {
            $e = DB::table('expenses')->whereNull('voided_at')->lockForUpdate()->find($this->payId);
            if (! $e || $this->pay_amount > round($e->amount - $e->paid, 2)) $this->fail('pay_amount', 'More than the balance.');
            $date = $this->paid_on; \App\Services\PeriodLock::check($date, 'paid_on');

            if ($this->method === 'cash' && $this->from_drawer) {
                $s = DB::table('shifts')->whereNull('closed_at')->lockForUpdate()->first() ?? $this->fail('from_drawer', 'Open a shift first.');
                if ($this->pay_amount > Figures::drawer($s)) $this->fail('pay_amount', 'Not enough cash in the drawer.');
                DB::table('cash_outs')->insert(['user_id' => auth()->id(), 'type' => 'bill', 'amount' => $this->pay_amount,
                    'note' => "Expense: {$e->payee}", 'created_at' => now(), 'updated_at' => now()]);
                $date = Batch::today();
            }

            DB::table('expense_payments')->insert(['expense_id' => $e->id, 'user_id' => auth()->id(), 'amount' => $this->pay_amount,
                'method' => $this->method, 'reference' => $this->reference ?: null, 'paid_on' => $date, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('expenses')->where('id', $e->id)->increment('paid', round($this->pay_amount, 2));
        });
        $this->closePay();
    }

    public function closePay()
    {
        $this->reset('payId', 'pay_amount', 'method', 'reference', 'from_drawer');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.expenses', [
            'expenses' => DB::table('expenses')->whereNull('voided_at')->whereBetween('incurred_on', [$this->from, $this->to])->orderByDesc('incurred_on')->get(),
            'unpaid' => (float) DB::table('expenses')->whereNull('voided_at')->sum(DB::raw('amount - paid')),
            'recurring' => DB::table('recurring_expenses')->get(),
            'payments' => DB::table('expense_payments as p')->join('expenses as e', 'e.id', '=', 'p.expense_id')->join('users as u', 'u.id', '=', 'p.user_id')
                ->whereBetween('p.paid_on', [$this->from, $this->to])->orderByDesc('p.id')->get(['p.*', 'e.payee', 'e.category', 'u.name as by']),
            'summary' => Figures::summary($this->from, $this->to),
            'breakdown' => Figures::expensesByCategory($this->from, $this->to),
        ]);
    }
}

