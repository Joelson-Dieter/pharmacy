<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = ['category_id', 'generic_name', 'dosage_form', 'strength', 'prescription_only'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
