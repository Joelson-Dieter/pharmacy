<?php
namespace App\Services;

use App\Models\PharmacyDetail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Ledger
{
    // Each line is [date, account, amount, memo]. Positive = debit, negative = credit.
    public static function syncAccounts()
    {
        foreach (DB::table('money_accounts')->get() as $a) {
            if ($a->name === 'Bank' || preg_match('/pesa|till/i', $a->name)) continue;
            DB::table('accounts')->updateOrInsert(['code' => '1010.'.str_pad($a->id, 3, '0', STR_PAD_LEFT)], ['name' => $a->name, 'type' => 'asset']);
        }
    }

    public static function lines()
    {
        self::syncAccounts(); $out = [];
        $day = fn ($t) => Carbon::parse($t, 'UTC')->timezone('Africa/Nairobi')->toDateString();
        $post = function ($date, $debit, $credit, $amount, $memo) use (&$out) {
            $amount = round($amount, 2);
            if ($amount == 0) return;
            $out[] = [$date, (string) $debit, $amount, $memo];
            $out[] = [$date, (string) $credit, -$amount, $memo];
        };
        $money = fn ($method) => ['cash' => '1000', 'mpesa' => '1020'][$method] ?? '1010';
        $expense = DB::table('accounts')->where('type', 'expense')->pluck('code', 'name');

        $vatOn = (bool) PharmacyDetail::value('vat_registered');
        $items = DB::table('sale_items')->groupBy('sale_id')->selectRaw('sale_id, sum(quantity * unit_cost) cost, sum(quantity * unit_price * tax_rate / (100 + tax_rate)) vat')->get()->keyBy('sale_id');
        foreach (DB::table('sales')->get() as $s) {
            $d = $day($s->created_at); $memo = "Sale #{$s->id}";
            $vat = $vatOn ? round($items[$s->id]->vat ?? 0, 2) : 0;
            foreach (['1000' => $s->cash, '1020' => $s->mpesa, '1100' => $s->credit] as $code => $amount) $post($d, $code, '4000', $amount, $memo);
            $post($d, '4000', '2200', $vat, "$memo VAT");
            $post($d, '5000', '1200', $items[$s->id]->cost ?? 0, "$memo cost");
        }
        foreach (DB::table('purchases')->get() as $p) $post($p->received_on, '1200', '2000', $p->total, "Stock received, GRN-{$p->id}");
        foreach (DB::table('stock_movements as m')->join('batches as b', 'b.id', '=', 'm.batch_id')
            ->whereIn('m.type', ['damaged', 'expired', 'correction_in', 'correction_out', 'count', 'returned'])->get(['m.*', 'b.unit_cost']) as $m) {
            $post($day($m->created_at), '1200', $m->type === 'returned' ? '2000' : '5100', $m->quantity * $m->unit_cost, "Stock {$m->type} #{$m->id}");
        }
        foreach (DB::table('supplier_payments')->get() as $p) $post($day($p->created_at), '2000', $money($p->method), $p->amount, "Supplier payment #{$p->id}");
        foreach (DB::table('repayments')->get() as $r) $post($day($r->created_at), $money($r->method), '1100', $r->amount, "Customer payment #{$r->id}");
        foreach (DB::table('expenses')->whereNull('voided_at')->get() as $e) $post($e->incurred_on, $expense[$e->category] ?? '6900', '2100', $e->amount, "Expense: {$e->payee}");
        foreach (DB::table('expense_payments')->get() as $p) $post($p->paid_on, '2100', $money($p->method), $p->amount, "Expense payment #{$p->id}");
        foreach (DB::table('cash_outs')->whereIn('type', ['expense', 'withdrawal'])->get() as $c) $post($day($c->created_at), $c->type === 'expense' ? '6000' : '3100', '1000', $c->amount, $c->note);
        foreach (DB::table('shifts')->whereNotNull('closed_at')->get() as $s) $post($day($s->closed_at), '1000', '6990', $s->counted - $s->expected, "Shift #{$s->id} count");
        foreach (DB::table('deposits as d')->join('money_sources as s', 's.id', '=', 'd.source_id')->join('money_accounts as a', 'a.id', '=', 'd.account_id')
            ->whereNull('d.reversed_at')->get(['d.*', 's.name as source', 'a.name as account']) as $d) {
            $to = preg_match('/pesa|till/i', $d->account) ? '1020' : ($d->account === 'Bank' ? '1010' : '1010.'.str_pad($d->account_id, 3, '0', STR_PAD_LEFT));
            $from = $d->is_pharmacy ? ($d->from_drawer ? '1000' : '1900') : (['Owner' => '3000', 'Loan' => '2300'][$d->source] ?? '2400');
            $post($d->deposited_on, $to, $from, $d->amount, "Deposit: {$d->source}");
        }
        foreach (DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->get(['j.id', 'j.dated_on', 'j.memo', 'l.*']) as $l) {
            $out[] = [$l->dated_on, $l->account_code, round($l->debit - $l->credit, 2), "Journal J{$l->journal_id}: {$l->memo}"];
        }
        return collect($out)->sortBy(0)->values();
    }
}

