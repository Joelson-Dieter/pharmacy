<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    protected $fillable = ['user_id', 'patient_id', 'patient', 'phone', 'age', 'allergies', 'prescriber', 'facility', 'written_on'];
    public function items() { return $this->hasMany(PrescriptionItem::class); }
}
