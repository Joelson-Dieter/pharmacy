<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = ['supplier_id', 'user_id', 'invoice_no', 'received_on', 'due_on'];
    protected static function booted() { static::creating(fn ($p) => $p->due_on = $p->dueDate()); }
    public function dueDate() { return \Illuminate\Support\Carbon::parse($this->received_on)->addDays((int) $this->supplier?->payment_terms)->toDateString(); }
    public function balance() { return round($this->total - $this->paid - $this->returned, 2); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function batches() { return $this->hasMany(Batch::class); }
}
