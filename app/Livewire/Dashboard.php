<?php
namespace App\Livewire;

use App\Models\{Batch, Product, Sale};
use App\Services\Figures;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        $today = Batch::today(); Figures::generateRecurring();
        $owner = auth()->user()->can('reports');
        $range = Figures::range($today, $today);

        if ($owner) {
            $t = Figures::summary($today, $today);
            $cards = [
                'Sales today' => $t['Sales'], 'Gross profit today' => $t['Gross profit'],
                'Net profit / loss this month' => Figures::summary(now('Africa/Nairobi')->startOfMonth()->toDateString(), $today)['Net profit (estimate)'], 'Customers owe' => DB::table('sales')->sum(DB::raw('credit - credit_paid')),
                'We owe suppliers' => DB::table('purchases')->whereRaw('total - paid - returned > 0')->sum(DB::raw('total - paid - returned')),
            ];
        } else {
            $cards = ['My sales today' => Sale::where('user_id', auth()->id())->whereBetween('created_at', $range)->sum('total')];
        }

        $low = Product::withSum(['batches as usable' => fn ($q) => $q->usable()], 'remaining')->orderBy('name')->get()
            ->filter(fn ($p) => (int) $p->usable <= $p->reorder_level);
        $expiring = Batch::with('product')->where('remaining', '>', 0)
            ->where('expires_on', '<=', now('Africa/Nairobi')->addDays(90)->toDateString())->orderBy('expires_on')->get();

        return view('livewire.dashboard', compact('cards', 'low', 'expiring'));
    }
}


