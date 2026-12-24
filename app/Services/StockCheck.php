<?php
namespace App\Services;

use App\Models\Product;

class StockCheck
{
    public static function cart(array $cart)
    {
        $short = []; $low = [];
        $products = Product::withSum(['batches as stock' => fn ($q) => $q->usable()], 'remaining')->whereIn('id', array_keys($cart))->get();

        foreach ($products as $p) {
            $want = (int) $cart[$p->id];
            $have = (int) $p->stock;
            if ($want > $have) {
                $short[] = "{$p->name} is low in stock: only $have available, so $want can't be sold.";
            } elseif ($want > 0 && $have - $want <= $p->reorder_level) {
                $low[] = "{$p->name} will have ".($have - $want).' left after this sale. Please reorder.';
            }
        }

        return compact('short', 'low');
    }
}
