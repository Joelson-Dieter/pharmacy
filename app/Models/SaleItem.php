<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    const TAXES = ['standard' => ['Standard 16%', 16], 'zero' => ['Zero-rated', 0], 'exempt' => ['Exempt', 0], 'non_vat' => ['Non-VAT', 0]];
    protected $fillable = ['sale_id', 'product_id', 'batch_id', 'quantity', 'unit_price', 'unit_cost', 'original_item_id', 'tax_type', 'tax_rate'];

    protected static function booted()
    {
        static::creating(function ($item) {
            if ($item->original_item_id) return;
            $item->tax_type = Product::whereKey($item->product_id)->value('tax_type');
            $item->tax_rate = self::TAXES[$item->tax_type][1] ?? 0;
        });
    }

    public static function breakdown($query)
    {
        return $query->toBase()->selectRaw('tax_type, tax_rate, sum(quantity * unit_price) gross')
            ->groupBy('tax_type', 'tax_rate')->get()->map(function ($r) {
                $r->label = self::TAXES[$r->tax_type][0] ?? 'Not classified';
                $r->vat = round($r->gross * $r->tax_rate / (100 + $r->tax_rate), 2);
                $r->net = round($r->gross - $r->vat, 2);
                return $r;
            });
    }

    public function product() { return $this->belongsTo(Product::class); }
}
