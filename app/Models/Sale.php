<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = ['user_id', 'total', 'cash', 'mpesa', 'mpesa_code', 'change_given', 'customer_id', 'credit',
        'credit_paid', 'due_on', 'original_sale_id', 'reason', 'refund_reference'];
    public function items() { return $this->hasMany(SaleItem::class); }
    public function user() { return $this->belongsTo(User::class); }
}
