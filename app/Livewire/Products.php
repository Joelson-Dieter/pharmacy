<?php

namespace App\Livewire;

use App\Models\Medicine;
use App\Models\Product;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Products extends Component
{
    use WithPagination;

    public $search = '', $message = '';
    public $showForm = false, $editingId = null;
    public $medicine_id = '', $name = '', $barcode = '', $unit = 'Tablet';
    public $pack_size = 1, $pack_cost = '', $selling_price = '', $reorder_level = 0;

    public function mount() { $this->search = (string) request('q', ''); } public function boot()
    {
        abort_unless(auth()->user()?->can('inventory'), 403);
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function create()
    {
        $this->cancel();
        $this->message = '';
        $this->showForm = true;
    }

    public function edit($id)
    {
        $this->create();
        $product = Product::findOrFail($id);
        $this->editingId = $product->id;
        $this->fill($product->only('medicine_id', 'name', 'barcode', 'unit', 'pack_size', 'pack_cost', 'selling_price', 'reorder_level'));
    }

    public function save()
    {
        $data = $this->validate([
            'medicine_id' => 'nullable|exists:medicines,id',
            'name' => 'required|max:150',
            'barcode' => ['nullable', 'max:60', Rule::unique('products')->ignore($this->editingId)],
            'unit' => 'required|max:30',
            'pack_size' => 'required|integer|min:1',
            'pack_cost' => 'required|numeric|min:0|max:99999999',
            'selling_price' => 'required|numeric|min:0|max:99999999',
            'reorder_level' => 'required|integer|min:0',
        ]);
        $data['medicine_id'] = $data['medicine_id'] ?: null;
        $data['barcode'] = $data['barcode'] ?: null;

        Product::updateOrCreate(['id' => $this->editingId], $data);
        $this->message = $data['name'].' saved.';
        $this->cancel();
    }

    public function cancel()
    {
        $this->reset('showForm', 'editingId', 'medicine_id', 'name', 'barcode', 'unit', 'pack_size', 'pack_cost', 'selling_price', 'reorder_level');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.products', [
            'medicines' => Medicine::orderBy('generic_name')->get(),
            'products' => Product::with('medicine')
                ->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('barcode', $this->search))
                ->orderBy('name')
                ->paginate(35),
        ]);
    }
}



