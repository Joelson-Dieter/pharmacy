<?php

namespace App\Livewire;

use App\Models\Supplier;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Suppliers extends Component
{
    public $showForm = false, $editingId = null, $name = '', $phone = '';

    public function boot()
    {
        abort_unless(auth()->user()?->can('purchases'), 403);
    }

    public function create()
    {
        $this->cancel();
        $this->showForm = true;
    }

    public function edit($id)
    {
        $this->create();
        $supplier = Supplier::findOrFail($id);
        $this->editingId = $supplier->id;
        $this->name = $supplier->name;
        $this->phone = $supplier->phone;
    }

    public function save()
    {
        $data = $this->validate([
            'name' => ['required', 'max:150', Rule::unique('suppliers')->ignore($this->editingId)],
            'phone' => 'nullable|max:30',
        ]);
        Supplier::updateOrCreate(['id' => $this->editingId], $data);
        $this->cancel();
    }

    public function cancel()
    {
        $this->reset();
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.suppliers', ['suppliers' => Supplier::orderBy('name')->get()]);
    }
}
