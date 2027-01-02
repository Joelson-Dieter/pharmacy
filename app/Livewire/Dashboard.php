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

        $notes = ["My sales $label" => 'Total of the sales you served, less your refunds'];
        if (isset($t)) {
            $n = fn ($x) => number_format($x, 2);
            $adjust = $t['Stock losses / gains'];
            $spent = Figures::expensesByCategory($from, $today)->map(fn ($x, $name) => "$name {$n($x)}")->join(' + ');
            $notes = [
                "Sales $label" => "Cash {$n($t['Cash sales'])} + M-Pesa {$n($t['M-Pesa sales'])} + credit {$n($t['Credit sales'])}",
                "Cash received $label" => "Cash sales {$n($t['Cash sales'])} + debt repayments {$n($cards["Cash received $label"] - $t['Cash sales'])}",
                "M-Pesa received $label" => "M-Pesa sales {$n($t['M-Pesa sales'])} + debt repayments {$n($cards["M-Pesa received $label"] - $t['M-Pesa sales'])}",
                "Expenses $label" => $spent ?: 'No expenses in this period',
                "Gross profit $label" => "Sales {$n($t['Sales'])} minus cost of goods sold {$n($t['Cost of goods sold'])}",
                "Net profit / loss $label" => "Gross profit {$n($t['Gross profit'])} minus expenses {$n($t['Expenses'])}".($adjust ? ($adjust < 0 ? ' minus stock losses ' : ' plus stock gains ').$n(abs($adjust)) : ''),
                'Customers owe (now)' => 'All credit sales not yet paid',
                'We owe suppliers (now)' => 'Invoice totals minus payments and returns',
            ];
        }

        if (isset($t)) {
            $n = fn ($x) => number_format($x, 2);
            $pochi = (float) Sale::where('is_pochi', true)->whereBetween('created_at', Figures::range($from, $today))->sum('mpesa');
            $key = "M-Pesa received $label";
            $repaid = $cards[$key] - $t['M-Pesa sales'];
            $mpesa = $t['M-Pesa sales'] - $pochi;
            $cards[$key] = $mpesa + $repaid;
            $notes["Sales $label"] = "Cash {$n($t['Cash sales'])} + M-Pesa {$n($mpesa)} + Pochi {$n($pochi)} + Credit {$n($t['Credit sales'])}";
            $notes[$key] = "M-Pesa sales {$n($mpesa)} + debt repayments {$n($repaid)}";
            $notes["Pochi la Biashara $label"] = 'Sales paid through Pochi';

            $ordered = [];
            foreach ($cards as $name => $value) {
                $ordered[$name] = $value;
                if ($name === $key) $ordered["Pochi la Biashara $label"] = $pochi;
            }
            $cards = $ordered;
        }

        $low = Product::withSum(['batches as usable' => fn ($q) => $q->usable()], 'remaining')->orderBy('name')->get()
            ->filter(fn ($p) => (int) $p->usable <= $p->reorder_level);
        $expiring = Batch::with('product')->where('remaining', '>', 0)
            ->where('expires_on', '<=', now('Africa/Nairobi')->addDays(90)->toDateString())->orderBy('expires_on')->get();

        return view('livewire.dashboard', compact('cards', 'notes', 'low', 'expiring'));
    }
}



