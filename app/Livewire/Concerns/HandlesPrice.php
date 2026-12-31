<?php
namespace App\Livewire\Concerns;

use App\Models\{Product, SaleItem};
use App\Services\Audit;

trait HandlesPrice
{
    public $prices = [];

    public function priceFor($product)
    {
        $typed = $this->prices[$product->id] ?? '';
        return is_numeric($typed) && $typed > 0 ? round((float) $typed, 2) : (float) $product->selling_price;
    }

    private function checkPrices($sale)
    {
        foreach (SaleItem::with('product')->where('sale_id', $sale->id)->get()->unique('product_id') as $item) {
            $typed = $this->prices[$item->product_id] ?? '';
            if ($typed !== '' && (! is_numeric($typed) || $typed <= 0 || $typed > 99999999)) $this->fail('cart', "Enter a valid price for {$item->product->name}.");
            $highestCost = SaleItem::where('sale_id', $sale->id)->where('product_id', $item->product_id)->max('unit_cost');
            if ($item->unit_price < round($highestCost, 2) && ! auth()->user()->can('settings')) {
                $this->fail('cart', "{$item->product->name} is below buying price. Only the owner can do this.");
            }
            if (round($item->unit_price, 2) != round($item->product->selling_price, 2)) {
                Audit::write('price changed at sale', "Sale #{$sale->id}: {$item->product->name}, usual {$item->product->selling_price}, sold at {$item->unit_price}");
            }
        }
    }
}
