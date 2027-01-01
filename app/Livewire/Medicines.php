<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Medicine;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Medicines extends Component
{
    use WithPagination;

    public $search = '', $message = '';
    public $showForm = false, $editingId = null;
    public $category_id = '', $generic_name = '', $dosage_form = '', $strength = '';
    public $prescription_only = false;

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
        $medicine = Medicine::findOrFail($id);
        $this->editingId = $medicine->id;
        $this->fill($medicine->only('category_id', 'generic_name', 'dosage_form', 'strength'));
        $this->prescription_only = (bool) $medicine->prescription_only;
    }

    public function save()
    {
        $data = $this->validate([
            'category_id' => 'required|exists:categories,id',
            'generic_name' => ['required', 'max:150', Rule::unique('medicines')
                ->where('dosage_form', $this->dosage_form)
                ->where('strength', (string) $this->strength)
                ->ignore($this->editingId)],
            'dosage_form' => 'required|max:80',
            'strength' => 'nullable|max:80',
            'prescription_only' => 'boolean',
        ]);
        $data['strength'] = (string) $data['strength'];

        Medicine::updateOrCreate(['id' => $this->editingId], $data);
        $this->message = $data['generic_name'].' saved.';
        $this->cancel();
    }

    public $new_category = '';

    public function addCategory()
    {
        $this->new_category = trim($this->new_category);
        $this->validate(['new_category' => 'required|max:150']);
        $this->category_id = Category::firstOrCreate(['name' => $this->new_category])->id;
        $this->new_category = '';
    }

    public function cancel()
    {
        $this->reset('showForm', 'editingId', 'category_id', 'generic_name', 'dosage_form', 'strength', 'prescription_only');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.medicines', [
            'categories' => Category::orderBy('name')->get(),
            'medicines' => Medicine::with('category')
                ->where('generic_name', 'like', "%{$this->search}%")
                ->orderBy('generic_name')
                ->paginate(35),
        ]);
    }
}



