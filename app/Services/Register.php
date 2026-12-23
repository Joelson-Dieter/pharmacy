<?php
namespace App\Services;

use App\Models\{Prescription, Sale, StockMovement};
use Illuminate\Support\Facades\DB;

class Register
{
    public static function entries($productId, $from, $to)
    {
        $balance = 0;
        [$start, $end] = Figures::range($from, $to);

        return StockMovement::with('batch.purchase.supplier', 'user')
            ->whereHas('batch', fn ($q) => $q->where('product_id', $productId))->orderBy('id')->get()
            ->map(function ($m) use (&$balance) {
                $m->balance = $balance += $m->quantity;
                return $m;
            })
            ->filter(fn ($m) => $m->created_at->between($start, $end))
            ->map(function ($m) {
                $m->details = $m->reason;
                if ($m->type === 'received') $m->details = 'From '.$m->batch->purchase->supplier->name.', invoice '.($m->batch->purchase->invoice_no ?: '-');
                if ($m->type === 'sale' && preg_match('/#(\d+)/', $m->reason, $x) && ($sale = Sale::find($x[1]))) {
                    $rx = Prescription::find($sale->prescription_id);
                    if ($rx) $m->details = "Sale #{$sale->id}: {$rx->patient}, ID {$sale->patient_id_no}, {$sale->patient_address}. Prescriber {$rx->prescriber} {$rx->facility} (RX-{$rx->id})";
                }
                $m->witness = DB::table('countersignatures as c')->join('users as u', 'u.id', '=', 'c.user_id')->where('c.stock_movement_id', $m->id)->value('u.name');
                return $m;
            });
    }
}
