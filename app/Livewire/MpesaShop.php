<?php
namespace App\Livewire;

use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class MpesaShop extends Component
{
    const UNITS = [1000, 500, 200, 100, 50, 40, 20, 10, 5, 1];

    public $qty = [], $float_amount = '', $added = '', $removed = '', $note = '', $message = '';

    protected $listeners = ['store-updated' => '$refresh'];
    public function boot() { abort_unless(auth()->user()?->can('banking'), 403); }

    private function cash() { return collect(self::UNITS)->sum(fn ($u) => $u * max(0, (int) ($this->qty[$u] ?? 0))); }
    private function last() { return DB::table('shop_counts')->whereNull('cancelled_at')->orderByDesc('id')->first(); }

    private function figures()
    {
        $total = $this->cash() + (float) $this->float_amount;
        $last = $this->last();
        $moved = $last ? (float) DB::table('store_entries')->whereNull('cancelled_at')->where('type', 'float')->where('created_at', '>', $last->created_at)->sum('amount') : 0;
        $expected = $last ? $last->total + (float) $this->added - (float) $this->removed + $moved : null;

        return ['moved' => $moved, 'cash' => $this->cash(), 'total' => $total, 'expected' => $expected, 'difference' => $expected === null ? 0 : round($total - $expected, 2)];
    }

    public function save()
    {
        $this->validate(['qty.*' => 'nullable|integer|min:0|max:1000000', 'float_amount' => 'required|numeric|min:0',
            'added' => 'nullable|numeric|min:0', 'removed' => 'nullable|numeric|min:0', 'note' => 'nullable|max:255']);
        $f = $this->figures();
        if (($f['difference'] != 0 || (float) $this->added || (float) $this->removed) && ! trim($this->note)) {
            return $this->addError('note', 'Add a note explaining the difference, or the money added or taken out.');
        }
        DB::table('shop_counts')->insert(['user_id' => auth()->id(), 'denominations' => json_encode(array_filter($this->qty)),
            'cash' => $f['cash'], 'float_amount' => (float) $this->float_amount, 'added' => (float) $this->added + $f['moved'], 'removed' => (float) $this->removed,
            'total' => $f['total'], 'difference' => $f['difference'], 'note' => $this->note ?: null, 'created_at' => now(), 'updated_at' => now()]);
        Audit::write('M-Pesa shop count', 'Total KES '.number_format($f['total'], 2).', difference '.number_format($f['difference'], 2));
        $this->reset('qty', 'float_amount', 'added', 'removed', 'note');
        $this->message = 'Count saved.';
    }

    public function cancelLast()
    {
        abort_unless(auth()->user()->can('settings'), 403);
        if ($last = $this->last()) {
            DB::table('shop_counts')->where('id', $last->id)->update(['cancelled_at' => now()]);
            Audit::write('M-Pesa shop count cancelled', "Count #{$last->id}");
        }
    }

    public function render()
    {
        return view('livewire.mpesa-shop', $this->figures() + [
            'history' => DB::table('shop_counts as c')->join('users as u', 'u.id', '=', 'c.user_id')->orderByDesc('c.id')->limit(30)->get(['c.*', 'u.name']),
        ]);
    }
}

