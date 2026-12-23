<?php
namespace App\Livewire;

use App\Models\Supplier;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Suppliers extends Component
{
    const FIELDS = ['name' => 'Supplier name', 'contact_person' => 'Contact person', 'phone' => 'Phone', 'email' => 'Email',
        'payment_terms' => 'Payment terms (e.g. 30 days)', 'kra_pin' => 'KRA PIN', 'address' => 'Address'];
    public $showForm = false, $editingId = null, $form = [];

    public function boot() { abort_unless(auth()->user()?->can('purchases'), 403); }

    public function edit($id = null)
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->form = $id ? Supplier::findOrFail($id)->only(array_keys(self::FIELDS)) : array_fill_keys(array_keys(self::FIELDS), '');
        $this->showForm = true;
    }

    public function save()
    {
        $data = $this->validate(['form.name' => 'required|max:150|unique:suppliers,name,'.($this->editingId ?: 'NULL'),
            'form.contact_person' => 'nullable|max:150', 'form.phone' => 'required|max:30', 'form.email' => 'nullable|email',
            'form.payment_terms' => 'required|max:50', 'form.kra_pin' => 'nullable|max:20', 'form.address' => 'nullable|max:255'])['form'];
        Supplier::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
    }

    public function render() { return view('livewire.suppliers', ['suppliers' => Supplier::orderBy('name')->get()]); }
}
