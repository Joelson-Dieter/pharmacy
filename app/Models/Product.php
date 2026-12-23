<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['medicine_id', 'name', 'barcode', 'unit', 'pack_size', 'pack_cost', 'selling_price', 'reorder_level'];

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }
}
