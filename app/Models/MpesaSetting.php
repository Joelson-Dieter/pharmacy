<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MpesaSetting extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['consumer_key' => 'encrypted', 'consumer_secret' => 'encrypted', 'passkey' => 'encrypted'];
}
