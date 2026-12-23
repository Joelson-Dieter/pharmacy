<?php

namespace App\Livewire;

use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Movements extends Component
{
    use WithPagination;

    public $search = '', $type = '', $from = '', $to = '';

    public function boot()
    {
        abort_unless(auth()->user()?->can('inventory'), 403);
    }

    public function updated()
    {
        $this->resetPage();
    }

    public function render()
    {
        $utc = fn ($date) => Carbon::parse($date, 'Africa/Nairobi');

        $movements = StockMovement::with('batch.product', 'user')
            ->whereHas('batch.product', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->from, fn ($q) => $q->where('created_at', '>=', $utc($this->from)->startOfDay()->utc()))
            ->when($this->to, fn ($q) => $q->where('created_at', '<=', $utc($this->to)->endOfDay()->utc()))
            ->latest('id')->paginate(15);

        return view('livewire.movements', compact('movements'));
    }
}
