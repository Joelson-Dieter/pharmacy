<?php
namespace App\Services;

use Illuminate\Auth\Events\{Failed, Login};
use Illuminate\Support\Facades\{DB, Event};

class Audit
{
    public static function write($action, $details, $user = null)
    {
        if (! tenant()) return;
        DB::table('audit_logs')->insert(['user' => $user ?? auth()->user()?->email, 'action' => $action,
            'details' => mb_substr($details, 0, 2000), 'ip' => request()->ip(), 'created_at' => now()]);
    }

    public static function listen()
    {
        Event::listen(Login::class, fn ($e) => self::write('login', 'Signed in', $e->user->email));
        Event::listen(Failed::class, fn ($e) => self::write('login failed', 'Wrong password', $e->credentials['email'] ?? null));

        $watched = ['Product', 'Medicine', 'Customer', 'Supplier', 'User', 'Patient', 'PharmacyDetail', 'MpesaSetting'];
        foreach (['created', 'updated', 'deleted'] as $verb) {
            Event::listen("eloquent.$verb: *", function ($name, $data) use ($verb, $watched) {
                $model = $data[0];
                if (! auth()->check() || ! in_array(class_basename($model), $watched)) return;
                $changes = collect($verb === 'updated' ? $model->getChanges() : $model->getAttributes())
                    ->except(['password', 'remember_token', 'updated_at', 'created_at', 'logo', 'consumer_key', 'consumer_secret', 'passkey', 'token']);
                self::write("$verb ".class_basename($model), "#{$model->getKey()} ".$changes->toJson());
            });
        }

        DB::listen(function ($q) {
            if (preg_match('/^(insert|update|delete)\b.*?`(deposits|expenses|expense_payments|recurring_expenses|shifts|cash_outs|supplier_payments|role_has_permissions|model_has_roles)`/i', $q->sql, $m) && auth()->check()) {
                self::write("$m[1] $m[2]", $q->sql.' '.json_encode($q->bindings));
            }
        });
    }

    public static function requireShift($field)
    {
        if (! DB::table('shifts')->whereNull('closed_at')->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => 'Open a shift in Cash & Banking first.']);
        }
    }

    public static function cell($value)
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}

