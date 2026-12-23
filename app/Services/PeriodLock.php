<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodLock
{
    public static function until() { return DB::table('period_locks')->orderByDesc('id')->value('closed_until'); }

    public static function check($date, $field)
    {
        $until = self::until();
        if ($until && $date <= $until) throw ValidationException::withMessages([$field => "The books are closed up to $until."]);
    }
}
