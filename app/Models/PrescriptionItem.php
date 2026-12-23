<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PrescriptionItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['product_id', 'quantity', 'refills', 'instructions', 'dispensed'];
    public function product() { return $this->belongsTo(Product::class); }

    // units that can be given on this visit
    public function due() { return max(0, min($this->quantity, $this->quantity * (1 + $this->refills) - $this->dispensed)); }
}
