<?php
namespace App\Livewire;

use App\Models\{Batch, Prescription, Product};
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Prescriptions extends Component
{
    public $showForm = false, $search = '', $form = [], $lines = [];

    public function boot() { abort_unless(auth()->user()?->can('dispensing'), 403); }

    public function mount() { if ($id = request('patient')) { $this->create(); $this->form['patient_id'] = $id; } }

    public function create()
    {
        $this->resetValidation();
        $this->form = ['patient_id' => '', 'prescriber' => '', 'facility' => '', 'written_on' => Batch::today()];
        $this->lines = [];
        $this->addLine();
        $this->showForm = true;
    }

    public function addLine() { $this->lines[] = ['product_id' => '', 'quantity' => '', 'refills' => 0, 'instructions' => '']; }

    public function save()
    {
        $data = $this->validate([
            'form.patient_id' => 'required|exists:patients,id', 'form.prescriber' => 'required|max:150', 'form.facility' => 'nullable|max:150',
            'form.written_on' => 'required|date|before_or_equal:'.Batch::today(),
            'lines.*.product_id' => 'required|distinct|exists:products,id', 'lines.*.quantity' => 'required|integer|min:1|max:10000',
            'lines.*.refills' => 'required|integer|min:0|max:12', 'lines.*.instructions' => 'required|max:255',
        ]);
        $p = \App\Models\Patient::findOrFail($data['form']['patient_id']);
        $details = ['patient' => $p->name, 'phone' => $p->phone, 'age' => $p->age(), 'allergies' => $p->allergies, 'user_id' => auth()->id()];
        DB::transaction(fn () => Prescription::create($data['form'] + $details)->items()->createMany($data['lines']));
        $this->showForm = false;
    }

    public function render()
    {
        return view('livewire.prescriptions', [
            'list' => Prescription::with('items.product')->where(fn ($q) => $q->where('patient', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%"))->latest('id')->limit(30)->get(),
            'products' => Product::whereNotNull('medicine_id')->orderBy('name')->get(),
        ]);
    }
}

