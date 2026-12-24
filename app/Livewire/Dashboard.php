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
    const PERIODS = ['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year'];

    public $period = 'today';

    public function render()
    {
        Figures::generateRecurring();
        $now = now('Africa/Nairobi');
        $today = Batch::today();
        $from = match ($this->period) {
            'week' => $now->startOfWeek()->toDateString(),
            'month' => $now->startOfMonth()->toDateString(),
            'year' => $now->startOfYear()->toDateString(),
            default => $today,
        };
        $label = strtolower(self::PERIODS[$this->period] ?? 'Today');

        if (auth()->user()->can('reports')) {
            $t = Figures::summary($from, $today);
            $cards = [
                "Sales $label" => $t['Sales'],
                "Cash received $label" => $t['Cash sales'] + DB::table('repayments')->where('method', 'cash')->whereBetween('created_at', Figures::range($from, $today))->sum('amount'),
                "M-Pesa received $label" => $t['M-Pesa sales'] + DB::table('repayments')->where('method', 'mpesa')->whereBetween('created_at', Figures::range($from, $today))->sum('amount'),
                "Expenses $label" => $t['Expenses'],
                "Gross profit $label" => $t['Gross profit'],
                "Net profit / loss $label" => $t['Net profit (estimate)'],
                'Customers owe (now)' => DB::table('sales')->sum(DB::raw('credit - credit_paid')),
                'We owe suppliers (now)' => DB::table('purchases')->whereRaw('total - paid - returned > 0')->sum(DB::raw('total - paid - returned')),
            ];
        } else {
            $cards = ["My sales $label" => Sale::where('user_id', auth()->id())->whereBetween('created_at', Figures::range($from, $today))->sum('total')];
        }

        $low = Product::withSum(['batches as usable' => fn ($q) => $q->usable()], 'remaining')->orderBy('name')->get()
            ->filter(fn ($p) => (int) $p->usable <= $p->reorder_level);
        $expiring = Batch::with('product')->where('remaining', '>', 0)
            ->where('expires_on', '<=', now('Africa/Nairobi')->addDays(90)->toDateString())->orderBy('expires_on')->get();

        return view('livewire.dashboard', compact('cards', 'low', 'expiring'));
    }
}

