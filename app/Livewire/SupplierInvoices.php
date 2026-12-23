<?php
namespace App\Livewire;

use App\Models\{Batch, Purchase, StockMovement};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class SupplierInvoices extends Component
{
    public $mode = '', $selected = null, $amount = '', $method = 'bank', $reference = '';
    public $batch_id = '', $quantity = '', $reason = '';

    public function boot() { abort_unless(auth()->user()?->can('purchases'), 403); }
    public function open($mode, $id) { $this->close(); $this->mode = $mode; $this->selected = $id; }
    public function close() { $this->reset(); $this->resetValidation(); }

    public function pay()
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $this->validate(['amount' => 'required|numeric|min:1', 'method' => 'required|in:cash,mpesa,bank,cheque', 'reference' => 'required_unless:method,cash|max:60']);
        DB::transaction(function () {
            $p = Purchase::lockForUpdate()->findOrFail($this->selected);
            if ($this->amount > $p->balance()) throw ValidationException::withMessages(['amount' => 'More than the balance.']);
            if ($this->method === 'cash') \App\Services\Audit::requireShift('amount');
            DB::table('supplier_payments')->insert(['purchase_id' => $p->id, 'user_id' => auth()->id(), 'amount' => $this->amount,
                'method' => $this->method, 'reference' => $this->reference ?: null, 'created_at' => now(), 'updated_at' => now()]);
            $p->increment('paid', round($this->amount, 2));
        });
        $this->close();
    }

    public function sendBack()
    {
        $this->validate(['batch_id' => 'required', 'quantity' => 'required|integer|min:1', 'reason' => 'required|max:255']);
        DB::transaction(function () {
            $p = Purchase::lockForUpdate()->findOrFail($this->selected);
            $b = Batch::where('purchase_id', $p->id)->lockForUpdate()->findOrFail($this->batch_id);
            if ($this->quantity > $b->remaining) throw ValidationException::withMessages(['quantity' => "Only {$b->remaining} left."]);
            $b->update(['remaining' => $b->remaining - $this->quantity]);
            StockMovement::create(['batch_id' => $b->id, 'user_id' => auth()->id(), 'type' => 'returned',
                'quantity' => -$this->quantity, 'balance_after' => $b->remaining, 'reason' => $this->reason]);
            $p->increment('returned', round($this->quantity * $b->unit_cost, 2));
        });
        $this->close();
    }

    public function render()
    {
        return view('livewire.supplier-invoices', [
            'invoices' => Purchase::with('supplier')->latest('id')->get(),
            'batches' => Batch::with('product')->where('purchase_id', $this->selected)->where('remaining', '>', 0)->get(),
        ]);
    }
}

