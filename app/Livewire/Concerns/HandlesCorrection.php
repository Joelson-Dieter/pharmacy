<?php
namespace App\Livewire\Concerns;

use App\Models\{Batch, Purchase, StockMovement};
use App\Services\{Audit, PeriodLock};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait HandlesCorrection
{
    public $fix_id = null, $fix_qty = '', $fix_reason = '';

    public function openFix($id)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $this->resetValidation();
        $this->fix_id = $id;
        $this->fix_qty = Batch::findOrFail($id)->quantity;
        $this->fix_reason = '';
    }

    public function closeFix() { $this->reset('fix_id', 'fix_qty', 'fix_reason'); $this->resetValidation(); }

    public function saveFix()
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $this->validate(['fix_qty' => 'required|integer|min:0|max:10000000', 'fix_reason' => 'required|max:200']);

        DB::transaction(function () {
            $batch = Batch::with('product')->lockForUpdate()->findOrFail($this->fix_id);
            $purchase = Purchase::lockForUpdate()->findOrFail($batch->purchase_id);
            PeriodLock::check(substr((string) $purchase->received_on, 0, 10), 'fix_qty');

            $old = (int) $batch->quantity;
            $diff = (int) $this->fix_qty - $old;
            if ($diff === 0) return;
            if ($batch->remaining + $diff < 0) {
                $used = $old - $batch->remaining;
                throw ValidationException::withMessages(['fix_qty' => "$used units are already sold or removed, so it can't be less than that."]);
            }

            $value = round((int) $this->fix_qty * $batch->unit_cost, 2) - round($old * $batch->unit_cost, 2);
            $batch->update(['quantity' => (int) $this->fix_qty, 'remaining' => $batch->remaining + $diff]);
            $purchase->increment('total', round($value, 2));
            StockMovement::create(['batch_id' => $batch->id, 'user_id' => auth()->id(), 'type' => 'receipt_fix',
                'quantity' => $diff, 'balance_after' => $batch->remaining, 'reason' => $this->fix_reason]);
            Audit::write('receipt corrected', "{$batch->product->name} batch {$batch->batch_no}: received $old changed to {$this->fix_qty}. {$this->fix_reason}");
        });

        $this->closeFix();
        $this->message = 'Receipt corrected.';
    }
}
