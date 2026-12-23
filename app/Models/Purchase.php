<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = ['supplier_id', 'user_id', 'invoice_no', 'received_on'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
