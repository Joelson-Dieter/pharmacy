<?php
namespace App\Livewire;

use App\Models\Batch;
use App\Services\Figures;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Reports extends Component
{
    public $from, $to;

    public function boot() { abort_unless(auth()->user()?->can('reports'), 403); }

    public function mount()
    {
        $this->to = Batch::today();
        $this->from = now('Africa/Nairobi')->startOfMonth()->toDateString();
    }

    private function products()
    {
        return DB::table('sale_items as i')->join('products as p', 'p.id', '=', 'i.product_id')
            ->whereBetween('i.created_at', Figures::range($this->from, $this->to))
            ->groupBy('p.id', 'p.name')
            ->selectRaw('p.name, sum(i.quantity) units, sum(i.quantity * i.unit_price) revenue, sum(i.quantity * (i.unit_price - i.unit_cost)) profit')
            ->orderByDesc('revenue')->get();
    }

    public function export()
    {
        $rows = $this->products();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Product', 'Units', 'Sales', 'Gross profit'], ',', '"', '');
            foreach ($rows as $r) fputcsv($out, [\App\Services\Audit::cell($r->name), $r->units, $r->revenue, round($r->profit, 2)], ',', '"', '');
        }, "sales-{$this->from}-to-{$this->to}.csv");
    }

    public function render()
    {
        $ages = ['Not yet due' => 0, '1-30 days late' => 0, '31-60 days late' => 0, 'Over 60 days late' => 0];
        foreach (DB::table('sales')->whereColumn('credit', '>', 'credit_paid')->get() as $s) {
            $late = (int) Carbon::parse($s->due_on)->diffInDays(Carbon::parse(Batch::today()), false);
            $key = $late <= 0 ? 'Not yet due' : ($late <= 30 ? '1-30 days late' : ($late <= 60 ? '31-60 days late' : 'Over 60 days late'));
            $ages[$key] += $s->credit - $s->credit_paid;
        }

        return view('livewire.reports', [
            'summary' => Figures::summary($this->from, $this->to),
            'products' => $this->products(),
            'ages' => $ages,
        ]);
    }
}

