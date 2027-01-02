<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Sales extends Component
{
    use \App\Livewire\Concerns\HandlesStk; use \App\Livewire\Concerns\HandlesPrice;
    use \App\Livewire\Concerns\HandlesRx;

    public $search = '', $cart = [], $lastSaleId = null;
    public $method = 'cash', $tendered = '', $mpesa_amount = '', $mpesa_code = '', $rx_seen = false, $customer_id = '';

    public function mount() { $this->search = (string) request('q', ''); }

    public function boot()
    {
        abort_unless(auth()->user()?->can('sales'), 403);
    }

    public function add($id)
    {
        Product::findOrFail($id);
        $this->cart[$id] = (int) ($this->cart[$id] ?? 0) + 1;
        $this->lastSaleId = null;
        $this->search = '';
    }

    public function quickAdd()
    {
        $matches = Product::where('barcode', $this->search)->get();
        if ($matches->isEmpty()) {
            $matches = Product::where('name', 'like', "%{$this->search}%")->limit(2)->get();
        }
        if ($this->search !== '' && $matches->count() === 1) {
            $this->add($matches->first()->id);
        }
    }

    public function remove($id)
    {
        unset($this->cart[$id], $this->prices[$id]);
    }

    private function applyCredit($sale, $cents)
    {
        if (! $cents) return;
        $customer = \App\Models\Customer::lockForUpdate()->find($this->customer_id);
        if (! $customer) $this->fail('customer_id', 'Choose a customer.');
        if ($customer->overdue() > 0) $this->fail('customer_id', 'This customer has an overdue balance.');
        if ((int) round($customer->balance() * 100) + $cents > (int) round($customer->credit_limit * 100)) {
            $this->fail('customer_id', 'This sale is over the credit limit.');
        }
        $sale->fill(['customer_id' => $customer->id, 'credit' => $cents / 100,
            'due_on' => now('Africa/Nairobi')->addDays($customer->payment_days)->toDateString()]);
    }

    private function fail($key, $message)
    {
        throw ValidationException::withMessages([$key => $message]);
    }

    public function checkout()
    {
        $this->mpesa_code = strtoupper(trim($this->mpesa_code));
        $this->validate([
            'cart' => 'required|array|min:1',
            'cart.*' => 'required|integer|min:1|max:10000',
            'method' => 'required|in:cash,mpesa,split,credit,pochi',
            'tendered' => 'required_if:method,cash,split|nullable|numeric|min:0',
            'mpesa_amount' => 'required_if:method,split|nullable|numeric|min:1',
            'mpesa_code' => 'exclude_unless:method,mpesa,split,pochi|required|alpha_num|size:10|unique:sales,mpesa_code',
        ]);

        $sale = DB::transaction(function () {
            $sale = Sale::create(['user_id' => auth()->id(), 'total' => 0]);
            $total = 0; // in cents
            $cart = $this->cart;
            ksort($cart);

            foreach ($cart as $id => $quantity) {
                $product = Product::with('medicine')->findOrFail($id);
                if ($this->needsPrescription($product)) {
                    $this->fail('rx_seen', "Confirm the prescription for {$product->name}.");
                }

                $needed = (int) $quantity;
                $batches = Batch::where('product_id', $id)->where('remaining', '>', 0)->usable()
                    ->orderByRaw('expires_on is null, expires_on')->orderBy('id')
                    ->lockForUpdate()->get();

                if ($batches->sum('remaining') < $needed) {
                    $this->fail('cart', "Only {$batches->sum('remaining')} of {$product->name} available.");
                }

                foreach ($batches as $batch) {
                    if ($needed === 0) break;
                    $take = min($needed, $batch->remaining);
                    $needed -= $take;
                    $batch->update(['remaining' => $batch->remaining - $take]);

                    SaleItem::create([
                        'sale_id' => $sale->id, 'product_id' => $id, 'batch_id' => $batch->id,
                        'quantity' => $take, 'unit_price' => $this->priceFor($product), 'unit_cost' => $batch->unit_cost,
                    ]);
                    StockMovement::create([
                        'batch_id' => $batch->id, 'user_id' => auth()->id(), 'type' => 'sale',
                        'quantity' => -$take, 'balance_after' => $batch->remaining, 'reason' => "Sale #{$sale->id}",
                    ]);
                }

                $total += (int) round($this->priceFor($product) * 100) * (int) $quantity;
            }

            $mpesa = match ($this->method) {
                'mpesa', 'pochi' => $total,
                'split' => (int) round($this->mpesa_amount * 100),
                default => 0,
            };
            if ($this->method === 'split' && $mpesa >= $total) {
                $this->fail('mpesa_amount', 'The M-Pesa part must be less than the total.');
            }

            $credit = $this->method === 'credit' ? $total : 0; $cash = $total - $mpesa - $credit;
            $given = in_array($this->method, ['cash', 'split']) ? (int) round($this->tendered * 100) : 0;
            if ($given < $cash) {
                $this->fail('tendered', 'Cash given is not enough.');
            }

            $this->applyCredit($sale, $credit); $sale->update([
                'total' => $total / 100, 'cash' => $cash / 100, 'mpesa' => $mpesa / 100,
                'mpesa_code' => $mpesa ? $this->mpesa_code : null,
                'change_given' => ($given - $cash) / 100,
            ]);

            $this->checkPrices($sale); if ($this->method === 'pochi') $sale->forceFill(['is_pochi' => true])->save(); $this->recordRx($sale); $this->claimStk($sale, $mpesa); return $sale;
        }, 3);

        $this->reset();
        $this->lastSaleId = $sale->id;
    }

    public function render()
    {
        $usable = ['batches as stock' => fn ($q) => $q->usable()];

        $results = Product::with('medicine')->withSum($usable, 'remaining')
            ->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('barcode', $this->search)
                ->orWhereHas('medicine', fn ($m) => $m->where('generic_name', 'like', "%{$this->search}%")))
            ->orderBy('name')->limit(8)->get();

        $lines = Product::with('medicine')->whereIn('id', array_keys($this->cart))->get();
        $total = $lines->sum(fn ($p) => $this->priceFor($p) * max(0, (int) $this->cart[$p->id]));
        $needsRx = $lines->contains(fn ($p) => $p->medicine?->prescription_only);
        $recent = Sale::latest('id')->limit(5)->get();

        return view('livewire.sales', compact('results', 'lines', 'total', 'needsRx', 'recent'));
    }
}
















