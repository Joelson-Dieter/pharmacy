<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $fillable = ['purchase_id', 'product_id', 'batch_no', 'made_on', 'expires_on', 'quantity', 'remaining', 'unit_cost'];
    protected $casts = ['made_on' => 'date', 'expires_on' => 'date'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }
}
