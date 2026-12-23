<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class StockCount extends Component
{
    public $counted = [], $expected = [], $note = '', $message = '';

    public function boot()
    {
        abort_unless(auth()->user()?->can('inventory'), 403);
    }

    public function mount()
    {
        $this->expected = Batch::where('remaining', '>', 0)->pluck('remaining', 'id')->all();
    }

    public function save()
    {
        $this->counted = array_filter($this->counted, fn ($v) => $v !== '' && $v !== null);
        $this->validate(['counted' => 'required|array|min:1', 'counted.*' => 'integer|min:0|max:1000000', 'note' => 'nullable|max:255']);

        DB::transaction(function () {
            foreach ($this->counted as $id => $count) {
                $batch = Batch::with('product')->lockForUpdate()->findOrFail($id);
                $change = (int) $count - $batch->remaining;

                if ($batch->remaining !== (int) ($this->expected[$id] ?? -1)) {
                    throw ValidationException::withMessages(['counted' => "{$batch->product->name} changed while counting. Reload the page and count it again."]);
                }
                if ($change !== 0 && ! $this->note) {
                    throw ValidationException::withMessages(['note' => 'Explain the differences in the note.']);
                }

                $batch->update(['remaining' => (int) $count]);
                StockMovement::create([
                    'batch_id' => $batch->id, 'user_id' => auth()->id(), 'type' => 'count',
                    'quantity' => $change, 'balance_after' => (int) $count, 'reason' => $this->note ?: null,
                ]);
            }
        });

        $this->reset('counted', 'note');
        $this->mount();
        $this->message = 'Stock count saved.';
    }

    public function render()
    {
        return view('livewire.stock-count', [
            'batches' => Batch::with('product')->whereIn('id', array_keys($this->expected))->get()->sortBy('product.name'),
            'history' => StockMovement::with('batch.product', 'user')->where('type', 'count')->latest('id')->limit(20)->get(),
        ]);
    }
}
