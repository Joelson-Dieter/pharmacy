<?php
namespace App\Livewire;

use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class StoreBalance extends Component
{
    public $type = 'float', $amount = '', $note = '';

    public function boot() { abort_unless(auth()->user()?->can('settings'), 403); }

    private function last() { return DB::table('store_entries')->whereNull('cancelled_at')->orderByDesc('id')->lockForUpdate()->first(); }

    public function save()
    {
        $this->validate(['type' => 'required|in:add,float', 'amount' => 'required|numeric|min:1|max:999999999', 'note' => 'nullable|max:200']);
        DB::transaction(function () {
            $balance = (float) ($this->last()->balance ?? 0) + ($this->type === 'add' ? 1 : -1) * (float) $this->amount;
            if ($balance < 0) throw ValidationException::withMessages(['amount' => 'The store balance is not enough.']);
            DB::table('store_entries')->insert(['user_id' => auth()->id(), 'type' => $this->type, 'amount' => $this->amount,
                'balance' => $balance, 'note' => $this->note ?: null, 'created_at' => now(), 'updated_at' => now()]);
            Audit::write('M-Pesa store', ($this->type === 'add' ? 'Added ' : 'Moved to float ').number_format($this->amount, 2).', balance '.number_format($balance, 2));
        });
        $this->reset('amount', 'note');
        $this->dispatch('store-updated');
    }

    public function cancelLast()
    {
        $last = $this->last();
        if (! $last) return;
        if (DB::table('shop_counts')->whereNull('cancelled_at')->where('created_at', '>=', $last->created_at)->exists()) {
            $this->addError('amount', 'A shop count was saved after this entry. Cancel that count first.');
            return;
        }
        DB::table('store_entries')->where('id', $last->id)->update(['cancelled_at' => now()]);
        Audit::write('M-Pesa store entry cancelled', "Entry #{$last->id}");
        $this->dispatch('store-updated');
    }

    public function render()
    {
        return view('livewire.store-balance', [
            'balance' => (float) (DB::table('store_entries')->whereNull('cancelled_at')->orderByDesc('id')->value('balance') ?? 0),
            'entries' => DB::table('store_entries')->whereNull('cancelled_at')->orderByDesc('id')->limit(10)->get(),
        ]);
    }
}
