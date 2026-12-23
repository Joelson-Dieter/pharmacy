<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $fillable = ['purchase_id', 'product_id', 'batch_no', 'made_on', 'expires_on', 'quantity', 'remaining', 'unit_cost'];
    protected $casts = ['made_on' => 'date', 'expires_on' => 'date'];

    protected static function booted()
    {
        static::created(function ($b) {
            Purchase::where('id', $b->purchase_id)->increment('total', round($b->quantity * $b->unit_cost, 2));
            StockMovement::create(['batch_id' => $b->id, 'user_id' => auth()->id(), 'type' => 'received',
                'quantity' => $b->quantity, 'balance_after' => $b->quantity]);
        });
    }

    public static function today() { return now('Africa/Nairobi')->toDateString(); }

    public function scopeUsable($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', self::today()));
    }

    public static function alertCount()
    {
        $expiring = self::where('remaining', '>', 0)->where('expires_on', '<=', now('Africa/Nairobi')->addDays(90)->toDateString())->count();
        $low = Product::withSum(['batches as usable' => fn ($q) => $q->usable()], 'remaining')
            ->get()->filter(fn ($p) => (int) $p->usable <= $p->reorder_level)->count();
        return $expiring + $low;
    }

    public function product() { return $this->belongsTo(Product::class); }
    public function purchase() { return $this->belongsTo(Purchase::class); }
}
