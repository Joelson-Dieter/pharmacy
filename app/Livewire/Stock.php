<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Stock extends Component
{
    #[Url]
    public $tab = 'levels';
    public $search = '', $days = 90, $message = '';
    public $batchId = null, $type = 'damaged', $quantity = '', $reason = '';

    public function boot()
    {
        abort_unless(auth()->user()?->can('inventory'), 403);
    }

    public function adjust($id)
    {
        $this->cancel();
        $this->message = '';
        $this->batchId = $id;
    }

    public function save()
    {
        $this->validate([
            'type' => 'required|in:damaged,expired,returned,correction_in,correction_out',
            'quantity' => 'required|integer|min:1|max:1000000',
            'reason' => 'required|max:255',
        ]);

        DB::transaction(function () {
            $batch = Batch::lockForUpdate()->findOrFail($this->batchId);
            $change = $this->type === 'correction_in' ? (int) $this->quantity : -(int) $this->quantity;

            if ($batch->remaining + $change < 0) {
                throw ValidationException::withMessages(['quantity' => "Only {$batch->remaining} units are left."]);
            }

            $batch->update(['remaining' => $batch->remaining + $change]);
            StockMovement::create([
                'batch_id' => $batch->id, 'user_id' => auth()->id(), 'type' => $this->type,
                'quantity' => $change, 'balance_after' => $batch->remaining, 'reason' => $this->reason,
            ]);
        });

        $this->cancel();
        $this->message = 'Stock adjusted.';
    }

    public function cancel()
    {
        $this->reset('batchId', 'type', 'quantity', 'reason');
        $this->resetValidation();
    }

    public function render()
    {
        $today = Batch::today();
        $products = Product::with(['batches' => fn ($q) => $q->where('remaining', '>', 0)])->orderBy('name')->get();

        $rows = $products->map(function ($p) use ($today) {
            $usable = $p->batches->filter(fn ($b) => ! $b->expires_on || $b->expires_on->toDateString() >= $today);

            return [
                'name' => $p->name, 'unit' => $p->unit, 'units' => $usable->sum('remaining'),
                'reorder' => $p->reorder_level,
                'cost' => $usable->sum(fn ($b) => $b->remaining * $b->unit_cost),
                'sell' => $usable->sum('remaining') * $p->selling_price,
                'expired' => $p->batches->diff($usable)->sum(fn ($b) => $b->remaining * $b->unit_cost),
            ];
        });

        $totals = ['cost' => $rows->sum('cost'), 'sell' => $rows->sum('sell'), 'expired' => $rows->sum('expired')];

        if ($this->search !== '') {
            $rows = $rows->filter(fn ($r) => str_contains(strtolower($r['name']), strtolower($this->search)));
        }
        if ($this->tab === 'low') {
            $rows = $rows->filter(fn ($r) => $r['units'] <= $r['reorder']);
        }

        $batches = Batch::with('product')->where('remaining', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->tab === 'expiring', fn ($q) => $q->where('expires_on', '<=', now('Africa/Nairobi')->addDays((int) $this->days)->toDateString()))
            ->orderByRaw('expires_on is null, expires_on')->get();

        return view('livewire.stock', compact('rows', 'totals', 'batches', 'today'));
    }
}
