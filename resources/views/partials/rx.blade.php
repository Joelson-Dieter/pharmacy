@if ($rx_id && ($rx = \App\Models\Prescription::find($rx_id)))
    <div class="rounded-lg bg-amber-100 p-3 text-sm">
        <p class="font-semibold">Dispensing RX-{{ $rx->id }} for {{ $rx->patient }}</p>
        <p class="font-bold text-red-700">Allergies: {{ $rx->allergies ?: 'None recorded' }}</p>
        <label class="mt-2 block"><input type="checkbox" wire:model="allergy_checked"> Allergies checked with the patient</label>
        <label class="block"><input type="checkbox" wire:model="counselled"> Counselling given</label>
        <input wire:model="patient_id_no" placeholder="Patient ID number (controlled drugs)" class="mt-2 w-full rounded-lg border border-slate-300 bg-white p-2">
        <input wire:model="patient_address" placeholder="Patient address (controlled drugs)" class="mt-2 w-full rounded-lg border border-slate-300 bg-white p-2">
    </div>
@endif


