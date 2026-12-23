<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'credit_limit', 'payment_days'];

    public function sales() { return $this->hasMany(Sale::class); }
    public function repayments() { return $this->hasMany(Repayment::class); }

    public function unpaid() { return $this->sales()->whereColumn('credit', '>', 'credit_paid'); }

    public function balance() { return round((float) $this->unpaid()->sum(\DB::raw('credit - credit_paid')), 2); }

    public function overdue()
    {
        return round((float) $this->unpaid()->where('due_on', '<', Batch::today())->sum(\DB::raw('credit - credit_paid')), 2);
    }
}
