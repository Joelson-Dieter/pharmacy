<?php
namespace App\Livewire\Concerns;

use App\Models\Prescription;

trait HandlesRx
{
    public $allergy_checked = false, $counselled = false;
    public $rx_id = null, $patient_id_no = '', $patient_address = '';

    public function mountHandlesRx()
    {
        if (! request('rx') || ! auth()->user()->can('dispensing')) return;
        $rx = Prescription::with('items')->findOrFail(request('rx'));
        $this->rx_id = $rx->id;
        $patient = \App\Models\Patient::find($rx->patient_id);
        $this->patient_id_no = (string) $patient?->id_no;
        $this->patient_address = (string) $patient?->address;
        foreach ($rx->items as $i) {
            $qty = min($i->due(), (int) \App\Models\Batch::where('product_id', $i->product_id)->usable()->sum('remaining'));
            if ($qty) $this->cart[$i->product_id] = $qty;
        }
    }

    private function needsPrescription($product)
    {
        if (! $product->medicine?->prescription_only) return false;
        if (! auth()->user()->can('dispensing')) $this->fail('cart', "Only a pharmacist can sell {$product->name}.");
        return ! $this->rx_seen && ! \App\Models\PrescriptionItem::where('prescription_id', $this->rx_id)->where('product_id', $product->id)->exists();
    }

    private function recordRx($sale)
    {
        $controlled = \App\Models\Product::whereIn('id', array_keys($this->cart))->whereHas('medicine', fn ($q) => $q->where('is_controlled', true))->pluck('id');
        if ($controlled->isNotEmpty()) {
            if (! $this->rx_id) $this->fail('cart', 'Controlled medicine: dispense it from Prescriptions.');
            $allowed = \App\Models\PrescriptionItem::where('prescription_id', $this->rx_id)->pluck('product_id');
            if ($controlled->diff($allowed)->isNotEmpty()) $this->fail('cart', 'A controlled medicine is not on this prescription.');
            if (! trim($this->patient_id_no) || ! trim($this->patient_address)) $this->fail('cart', 'Enter the patient ID number and address.');
            $sale->forceFill(['patient_id_no' => trim($this->patient_id_no), 'patient_address' => trim($this->patient_address)])->save();
        }
        if (! $this->rx_id) return;
        abort_unless(auth()->user()->can('dispensing'), 403);
        $rx = Prescription::lockForUpdate()->findOrFail($this->rx_id);
        $given = false;
        foreach ($rx->items()->with('product')->get() as $i) {
            $qty = (int) ($this->cart[$i->product_id] ?? 0);
            if (! $qty) continue;
            if ($qty > $i->due()) $this->fail('cart', "Only {$i->due()} of {$i->product->name} can be dispensed now.");
            $i->increment('dispensed', $qty);
            $given = true;
        }
        if ($given && ! $this->allergy_checked) $this->fail('cart', 'Confirm that allergies were checked.');
        if ($given) $sale->forceFill(['prescription_id' => $rx->id, 'counselled' => (bool) $this->counselled])->save();
    }
}







