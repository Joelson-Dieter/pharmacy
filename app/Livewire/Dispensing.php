<?php
namespace App\Livewire;

use App\Models\{Prescription, Sale};
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dispensing extends Component
{
    public $tab = 'waiting', $search = '';

    public function boot() { abort_unless(auth()->user()?->can('dispensing'), 403); }

    public function render()
    {
        $match = fn ($q) => $q->where('patient', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%");

        $waiting = Prescription::with(['items.product' => fn ($q) => $q->withSum(['batches as stock' => fn ($b) => $b->usable()], 'remaining')])
            ->where($match)->oldest()->get()
            ->filter(fn ($rx) => $rx->items->sum(fn ($i) => $i->due()) > 0);

        $history = Sale::with('items.product', 'user')->whereNotNull('prescription_id')
            ->whereIn('prescription_id', Prescription::where($match)->select('id'))->latest('id')->limit(50)->get();

        return view('livewire.dispensing', [
            'waiting' => $waiting,
            'history' => $history,
            'patients' => Prescription::whereIn('id', $history->pluck('prescription_id'))->get()->keyBy('id'),
        ]);
    }
}
