<?php
namespace App\Livewire;

use App\Models\{Batch, Sale, SaleItem, StockMovement};
use App\Services\Figures;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Returns extends Component
{
    public $number = '', $saleId = null, $qty = [], $restock = [], $reason = '', $method = 'cash', $reference = '', $noteId = null;

    public function boot() { abort_unless(auth()->user()?->can('settings'), 403); }

    private function fail($message) { throw ValidationException::withMessages(['qty' => $message]); }

    private function items($saleId)
    {
        return SaleItem::with('product')->where('sale_id', $saleId)->whereNull('original_item_id')->get()->each(
            fn ($i) => $i->left = $i->quantity + (int) SaleItem::where('original_item_id', $i->id)->sum('quantity'));
    }

    public function find()
    {
        $this->reset('saleId', 'qty', 'restock', 'noteId');
        $sale = Sale::whereNull('original_sale_id')->find((int) $this->number);
        if (! $sale) $this->fail('No sale with that receipt number.');
        $this->saleId = $sale->id;
        foreach ($this->items($sale->id) as $i) $this->restock[$i->id] = true;
    }

    public function void()
    {
        $sale = Sale::findOrFail($this->saleId);
        if ($sale->created_at->timezone('Africa/Nairobi')->toDateString() !== Batch::today()) {
            $this->fail('Only today\'s sales can be voided. Use a return instead.');
        }
        foreach ($this->items($sale->id) as $i) {
            $this->qty[$i->id] = $i->left;
            $this->restock[$i->id] = true;
        }
        $this->save('Void: ');
    }

    public function save($prefix = '')
    {
        $this->validate([
            'reason' => 'required|max:200', 'method' => 'required|in:cash,mpesa',
            'qty.*' => 'nullable|integer|min:0', 'reference' => 'nullable|max:60',
        ]);

        $this->noteId = DB::transaction(function () use ($prefix) {
            $sale = Sale::lockForUpdate()->findOrFail($this->saleId);
            $lines = $this->items($sale->id)->filter(fn ($i) => (int) ($this->qty[$i->id] ?? 0) > 0);
            if ($lines->isEmpty()) $this->fail('Enter the quantity being returned.');

            $cents = 0;
            foreach ($lines as $i) {
                if ($this->qty[$i->id] > $i->left) $this->fail("Only {$i->left} of {$i->product->name} can be returned.");
                $cents += (int) round($i->unit_price * 100) * (int) $this->qty[$i->id];
            }

            // clear any unpaid debt on this sale first, then refund the rest
            $debt = min($cents, (int) round(($sale->credit - $sale->credit_paid) * 100));
            $refund = $cents - $debt;

            if ($refund && $this->method === 'cash') {
                $shift = DB::table('shifts')->whereNull('closed_at')->lockForUpdate()->first();
                if (! $shift) $this->fail('Open a shift before refunding cash.');
                if ($refund / 100 > Figures::drawer($shift)) $this->fail('Not enough cash in the drawer.');
            }
            if ($refund && $this->method === 'mpesa' && ! $this->reference) $this->fail('Enter the M-Pesa refund code.');

            $note = Sale::create([
                'user_id' => auth()->id(), 'customer_id' => $sale->customer_id, 'original_sale_id' => $sale->id,
                'total' => -$cents / 100, 'reason' => $prefix.$this->reason,
                'cash' => $this->method === 'cash' ? -$refund / 100 : 0,
                'mpesa' => $this->method === 'mpesa' ? -$refund / 100 : 0,
                'credit' => -$debt / 100, 'credit_paid' => -$debt / 100,
                'refund_reference' => $this->reference ?: null,
            ]);
            if ($debt) $sale->update(['credit_paid' => $sale->credit_paid + $debt / 100]);

            foreach ($lines as $i) {
                $quantity = (int) $this->qty[$i->id];
                $back = (bool) ($this->restock[$i->id] ?? false);

                SaleItem::create([
                    'sale_id' => $note->id, 'original_item_id' => $i->id, 'product_id' => $i->product_id, 'batch_id' => $i->batch_id,
                    'quantity' => -$quantity, 'unit_price' => $i->unit_price, 'unit_cost' => $back ? $i->unit_cost : 0,
                    'tax_type' => $i->tax_type, 'tax_rate' => $i->tax_rate,
                ]);

                if ($back) {
                    $batch = Batch::lockForUpdate()->findOrFail($i->batch_id);
                    $batch->update(['remaining' => $batch->remaining + $quantity]);
                    StockMovement::create([
                        'batch_id' => $batch->id, 'user_id' => auth()->id(), 'type' => 'sale_return',
                        'quantity' => $quantity, 'balance_after' => $batch->remaining, 'reason' => "Credit note #{$note->id}",
                    ]);
                }
            }

            return $note->id;
        }, 3);

        $this->reset('saleId', 'qty', 'restock', 'reason', 'reference', 'number');
    }

    public function render()
    {
        return view('livewire.returns', [
            'items' => $this->saleId ? $this->items($this->saleId) : collect(),
            'notes' => Sale::whereNotNull('original_sale_id')->latest('id')->limit(15)->get(),
        ]);
    }
}
