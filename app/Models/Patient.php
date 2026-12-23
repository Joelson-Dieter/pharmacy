<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Patient extends Model
{
    protected $fillable = ['name', 'phone', 'id_no', 'gender', 'dob', 'address', 'allergies', 'conditions'];
    public function prescriptions() { return $this->hasMany(Prescription::class); }
    public function age() { return $this->dob ? Carbon::parse($this->dob)->age.' yrs' : null; }
}
