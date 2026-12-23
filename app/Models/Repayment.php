<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Repayment extends Model
{
    protected $fillable = ['customer_id', 'user_id', 'amount', 'method', 'mpesa_code'];
}
