<?php
namespace App\Livewire;

use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class AccountTotals extends Component
{
    public $month, $name = '';

    public function boot() { abort_unless(auth()->user()?->can('banking'), 403); }
    public function mount() { $this->month = now('Africa/Nairobi')->format('Y-m'); }

    public static function check($accountId, $date, $field)
    {
        if (DB::table('account_closings')->where('account_id', $accountId)->where('month', substr((string) $date, 0, 7))->exists()) {
            throw ValidationException::withMessages([$field => 'This account is closed for that month.']);
        }
    }

    private function rows()
    {
        $this->validate(['month' => 'required|date_format:Y-m']);
        $sums = DB::table('deposits')->whereNull('reversed_at')->where('deposited_on', 'like', "{$this->month}-%")
            ->groupBy('account_id')->selectRaw('account_id, count(*) n, sum(amount) total, sum(case when is_pharmacy then amount else 0 end) pharmacy')->get()->keyBy('account_id');
        $closed = DB::table('account_closings')->where('month', $this->month)->pluck('total', 'account_id');

        return DB::table('money_accounts')->orderBy('name')->get()->map(function ($a) use ($sums, $closed) {
            $s = $sums[$a->id] ?? null;
            return (object) ['id' => $a->id, 'name' => $a->name, 'n' => $s->n ?? 0, 'pharmacy' => (float) ($s->pharmacy ?? 0),
                'total' => (float) ($s->total ?? 0), 'closed' => isset($closed[$a->id])];
        });
    }

    public function close($id = null)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $rows = $this->rows();
        if (now('Africa/Nairobi')->toDateString() < \Illuminate\Support\Carbon::parse($this->month.'-01')->endOfMonth()->toDateString()) {
            return $this->addError('month', 'This month has not ended yet.');
        }
        foreach ($rows->when($id, fn ($r) => $r->where('id', $id))->where('closed', false) as $a) {
            DB::table('account_closings')->insertOrIgnore(['account_id' => $a->id, 'month' => $this->month, 'total' => $a->total,
                'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            Audit::write('account closed', "{$a->name} {$this->month}: KES ".number_format($a->total, 2));
        }
    }

    public function reopen($id)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        DB::table('account_closings')->where('account_id', $id)->where('month', $this->month)->delete();
        Audit::write('account reopened', DB::table('money_accounts')->where('id', $id)->value('name')." {$this->month}");
    }

    public function add()
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $this->validate(['name' => 'required|max:100|unique:money_accounts,name']);
        DB::table('money_accounts')->insert(['name' => trim($this->name)]);
        $this->reset('name');
    }

    public function render() { return view('livewire.account-totals', ['rows' => $this->rows()]); }
}
