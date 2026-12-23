<?php
namespace App\Livewire;

use App\Models\Patient;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Patients extends Component
{
    const FIELDS = ['name' => 'Full name', 'phone' => 'Phone', 'id_no' => 'ID number', 'dob' => 'Date of birth', 'gender' => 'Gender', 'address' => 'Address', 'allergies' => 'Allergies', 'conditions' => 'Long-term conditions'];

    public $search = '', $showForm = false, $editingId = null, $form = [], $viewId = null;

    public function boot() { abort_unless(auth()->user()?->can('dispensing'), 403); }

    public function edit($id = null)
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->form = $id ? Patient::findOrFail($id)->only(array_keys(self::FIELDS)) : array_fill_keys(array_keys(self::FIELDS), '');
        $this->showForm = true;
    }

    public function save()
    {
        $data = $this->validate([
            'form.name' => 'required|max:150', 'form.phone' => 'nullable|max:30', 'form.id_no' => 'nullable|max:30',
            'form.dob' => 'nullable|date|before_or_equal:today', 'form.gender' => 'nullable|in:Female,Male',
            'form.address' => 'nullable|max:255', 'form.allergies' => 'nullable|max:255', 'form.conditions' => 'nullable|max:255',
        ])['form'];
        $data['dob'] = $data['dob'] ?: null;
        $p = Patient::updateOrCreate(['id' => $this->editingId], $data);
        // keep the safety details on their prescriptions current
        $p->prescriptions()->update(['patient' => $p->name, 'phone' => $p->phone, 'allergies' => $p->allergies]);
        $this->showForm = false;
    }

    public function render()
    {
        return view('livewire.patients', [
            'patients' => Patient::where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%")->orWhere('id_no', $this->search))->orderBy('name')->limit(50)->get(),
            'selected' => $this->viewId ? Patient::with('prescriptions.items.product')->find($this->viewId) : null,
        ]);
    }
}
