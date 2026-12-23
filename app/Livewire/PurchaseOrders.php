<?php
namespace App\Livewire;

use App\Models\{Product, PurchaseOrder, Supplier};
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PurchaseOrders extends Component
{
    public $showForm = false, $supplier_id = '', $lines = [];

    public function boot() { abort_unless(auth()->user()?->can('purchases'), 403); }
    public function create() { $this->reset(); $this->addLine(); $this->showForm = true; }
    public function addLine() { $this->lines[] = ['product_id' => '', 'packs' => 1, 'pack_cost' => '']; }
    public function close() { $this->reset(); $this->resetValidation(); }

    public function updatedLines($value, $key)
    {
        [$i, $field] = explode('.', $key) + [1 => ''];
        if ($field === 'product_id') $this->lines[$i]['pack_cost'] = Product::find($value)?->pack_cost ?? '';
    }

    public function save()
    {
        $data = $this->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'lines.*.product_id' => 'required|exists:products,id',
            'lines.*.packs' => 'required|integer|min:1',
            'lines.*.pack_cost' => 'required|numeric|min:0',
        ]);
        DB::transaction(fn () => PurchaseOrder::create(['supplier_id' => $data['supplier_id'], 'user_id' => auth()->id()])
            ->items()->createMany($data['lines']));
        $this->close();
    }

    public function cancelOrder($id)
    {
        PurchaseOrder::where('status', 'ordered')->where('id', $id)->update(['status' => 'cancelled']);
    }

    public function render()
    {
        return view('livewire.purchase-orders', [
            'orders' => PurchaseOrder::with('supplier', 'items')->latest('id')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }
}
