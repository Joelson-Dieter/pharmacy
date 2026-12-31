<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Purchases extends Component
{
    use WithPagination; use \App\Livewire\Concerns\HandlesCorrection;

    public $showForm = false, $message = '';
    public $supplier_id = '', $invoice_no = '', $received_on = '';
    public $lines = [], $order_id = null;

    public function boot()
    {
        abort_unless(auth()->user()?->can('purchases'), 403);
    }

    public function mount() { if ($o = \App\Models\PurchaseOrder::with('items')->where('status', 'ordered')->find(request('order'))) { $this->create(); $this->order_id = $o->id; $this->supplier_id = $o->supplier_id; $this->lines = $o->items->map(fn ($i) => ['product_id' => $i->product_id, 'batch_no' => '', 'made_on' => '', 'expires_on' => '', 'packs' => $i->packs, 'loose' => 0, 'pack_cost' => $i->pack_cost])->all(); } } public function create()
    {
        $this->cancel();
        $this->message = ''; $this->order_id = null;
        $this->received_on = now('Africa/Nairobi')->toDateString();
        $this->addLine();
        $this->showForm = true;
    }

    public function addLine()
    {
        $this->lines[] = ['product_id' => '', 'batch_no' => '', 'made_on' => '', 'expires_on' => '', 'packs' => 1, 'loose' => 0, 'pack_cost' => ''];
    }

    public function removeLine($i)
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);
    }

    public function updatedLines($value, $key)
    {
        [$i, $field] = explode('.', $key) + [1 => ''];
        if ($field === 'product_id') {
            $this->lines[$i]['pack_cost'] = Product::find($value)?->pack_cost ?? '';
        }
    }

    public function save()
    {
        $today = now('Africa/Nairobi')->toDateString();
        $data = $this->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'invoice_no' => 'nullable|max:60',
            'received_on' => "required|date|before_or_equal:$today",
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|exists:products,id',
            'lines.*.batch_no' => 'nullable|max:60',
            'lines.*.made_on' => "nullable|date|before_or_equal:$today",
            'lines.*.expires_on' => "nullable|date|after:$today",
            'lines.*.packs' => 'required|integer|min:0|max:100000',
            'lines.*.loose' => 'required|integer|min:0|max:100000',
            'lines.*.pack_cost' => 'required|numeric|min:0|max:99999999',
        ]);

        \App\Services\PeriodLock::check($data['received_on'], 'received_on'); DB::transaction(function () use ($data) {
            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'invoice_no' => $data['invoice_no'] ?: null,
                'received_on' => $data['received_on'],
                'user_id' => auth()->id(),
            ]);

            foreach ($data['lines'] as $i => $line) {
                $product = Product::findOrFail($line['product_id']);
                $units = $line['packs'] * $product->pack_size + $line['loose'];
                $errors = [];

                if ($units < 1) $errors[] = 'enter the quantity';
                if ($product->medicine_id && ! $line['batch_no']) $errors[] = 'batch number is required';
                if ($product->medicine_id && ! $line['expires_on']) $errors[] = 'expiry date is required';
                if ($line['made_on'] && $line['expires_on'] && $line['expires_on'] <= $line['made_on']) $errors[] = 'expiry must be after production';

                if ($errors) {
                    throw ValidationException::withMessages(['lines' => 'Item '.($i + 1).': '.implode(', ', $errors).'.']);
                }

                Batch::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'batch_no' => $line['batch_no'] ?: null,
                    'made_on' => $line['made_on'] ?: null,
                    'expires_on' => $line['expires_on'] ?: null,
                    'quantity' => $units,
                    'remaining' => $units,
                    'unit_cost' => $line['pack_cost'] / $product->pack_size,
                ]);
            }
        });

        $this->cancel();
        \App\Models\PurchaseOrder::where('id', $this->order_id)->update(['status' => 'received']); $this->message = 'Stock received.';
    }

    public function cancel()
    {
        $this->reset('showForm', 'supplier_id', 'invoice_no', 'received_on', 'lines');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.purchases', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'batches' => Batch::with('product', 'purchase.supplier')->latest('id')->paginate(10),
        ]);
    }
}






