<?php
namespace App\Services;

use App\Models\Batch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Figures
{
    public static function range($from, $to)
    {
        return [Carbon::parse($from, 'Africa/Nairobi')->startOfDay()->utc(), Carbon::parse($to, 'Africa/Nairobi')->endOfDay()->utc()];
    }

    public static function expensesByCategory($from, $to)
    {
        $list = DB::table('expenses')->whereNull('voided_at')->whereBetween('incurred_on', [$from, $to])
            ->groupBy('category')->selectRaw('category, sum(amount) total')->pluck('total', 'category')->map(fn ($v) => (float) $v);
        $drawer = (float) DB::table('cash_outs')->where('type', 'expense')->whereBetween('created_at', self::range($from, $to))->sum('amount');
        if ($drawer > 0) $list['Small cash expenses (drawer)'] = $drawer;
        return $list;
    }

    public static function summary($from, $to)
    {
        $range = self::range($from, $to);
        $sales = DB::table('sales')->whereBetween('created_at', $range);
        $items = DB::table('sale_items')->whereBetween('created_at', $range);
        $cost = (float) (clone $items)->sum(DB::raw('quantity * unit_cost'));
        $gross = (float) (clone $items)->sum(DB::raw('quantity * (unit_price - unit_cost)'));
        $expenses = (float) self::expensesByCategory($from, $to)->sum();
        $adjust = (float) DB::table('stock_movements as m')->join('batches as b', 'b.id', '=', 'm.batch_id')
            ->whereIn('m.type', ['damaged', 'expired', 'correction_in', 'correction_out', 'count'])
            ->whereBetween('m.created_at', $range)->sum(DB::raw('m.quantity * b.unit_cost'));

        return [
            'Sales' => (float) (clone $sales)->sum('total'),
            'Cash sales' => (float) (clone $sales)->sum('cash'),
            'M-Pesa sales' => (float) (clone $sales)->sum('mpesa'),
            'Credit sales' => (float) (clone $sales)->sum('credit'),
            'Cost of goods sold' => $cost,
            'Gross profit' => $gross,
            'Expenses' => $expenses,
            'Stock losses / gains' => $adjust,
            'Net profit (estimate)' => $gross - $expenses + $adjust,
        ];
    }

    public static function drawer($s)
    {
        $q = fn ($t) => DB::table($t)->where('created_at', '>=', $s->opened_at);
        return round($s->opening + $q('sales')->sum('cash')
            + $q('repayments')->where('method', 'cash')->sum('amount')
            - $q('supplier_payments')->where('method', 'cash')->sum('amount')
            - $q('cash_outs')->sum('amount')
            - $q('deposits')->where('from_drawer', true)->whereNull('reversed_at')->sum('amount'), 2);
    }

    public static function generateRecurring()
    {
        DB::transaction(function () {
            foreach (DB::table('recurring_expenses')->where('active', true)->lockForUpdate()->get() as $r) {
                $n = $r->generated;
                while (($date = self::nextDate($r->starts_on, $r->frequency, $n)) <= Batch::today()) {
                    DB::table('expenses')->insert(['category' => $r->category, 'payee' => $r->payee, 'note' => 'Recurring',
                        'amount' => $r->amount, 'incurred_on' => $date, 'due_on' => $date, 'created_at' => now(), 'updated_at' => now()]);
                    $n++;
                }
                DB::table('recurring_expenses')->where('id', $r->id)->update(['generated' => $n]);
            }
        });
    }

    public static function nextDate($start, $frequency, $n)
    {
        $d = Carbon::parse($start);
        return (match ($frequency) {
            'weekly' => $d->addWeeks($n),
            'monthly' => $d->addMonthsNoOverflow($n),
            'quarterly' => $d->addMonthsNoOverflow($n * 3),
            default => $d->addYearsNoOverflow($n),
        })->toDateString();
    }
}
