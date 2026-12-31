<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    const TYPES = ['received' => 'Received', 'receipt_fix' => 'Receipt correction', 'sale' => 'Sale', 'sale_return' => 'Customer return', 'damaged' => 'Damaged',
        'expired' => 'Expired write-off', 'returned' => 'Returned to supplier', 'correction_in' => 'Correction (add)',
        'correction_out' => 'Correction (remove)', 'count' => 'Stock count'];
    protected $fillable = ['batch_id', 'user_id', 'type', 'quantity', 'balance_after', 'reason'];
    public function batch() { return $this->belongsTo(Batch::class); }
    public function user() { return $this->belongsTo(User::class); }
}

