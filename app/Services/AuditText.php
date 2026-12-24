<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class AuditText
{
    public static function describe($action, $details)
    {
        $kes = fn ($v) => 'KES '.number_format((float) $v, 2);
        $name = fn ($table, $id) => DB::table($table)->where('id', $id)->value('name') ?? "#$id";

        if (preg_match('/^(created|updated|deleted) (\w+)$/', $action, $m) && preg_match('/^#(\S+) (.*)$/s', (string) $details, $d)) {
            $data = json_decode($d[2], true) ?: [];
            $thing = strtolower(preg_replace('/(?<!^)[A-Z]/', ' $0', $m[2]));
            $class = "App\\Models\\{$m[2]}";
            $label = $data['name'] ?? (class_exists($class) ? $class::find($d[1])?->name : null) ?? "#{$d[1]}";
            $verb = ['created' => 'Added', 'updated' => 'Changed', 'deleted' => 'Removed'][$m[1]];
            $fields = collect($data)->except(['id', 'name']);
            $changes = $m[1] !== 'updated' ? '' : $fields->map(function ($v, $k) use ($m) {
                $k = str_replace('_', ' ', $k);
                // patient details are private, so only name the field
                return $m[2] === 'Patient' ? $k : "$k to ".($v === null || $v === '' ? 'blank' : (is_scalar($v) ? $v : json_encode($v)));
            })->join(', ');
            return trim("$verb $thing $label".($changes ? ": $changes" : ''));
        }

        if (! preg_match('/^(insert|update|delete) (\w+)$/', $action, $m)) {
            return ucfirst($action).($details ? ": $details" : '');
        }
        [, $verb, $table] = $m;
        if (! preg_match('/^(.*?)\s(\[.*\])$/s', (string) $details, $p)) return ucfirst("$verb on ".str_replace('_', ' ', $table));
        [, $sql, $json] = $p;
        $values = json_decode($json, true) ?: [];

        if ($verb === 'insert') {
            preg_match('/\((.*?)\) values/s', $sql, $c);
            preg_match_all('/`(\w+)`/', $c[1] ?? '', $cols);
        } else {
            preg_match_all('/`(\w+)` = \?/', explode(' where ', $sql)[0], $cols);
        }
        $v = [];
        foreach ($cols[1] as $i => $col) $v[$col] = $values[$i] ?? null;
        $id = str_contains($sql, '`id` = ?') ? ($values[count($cols[1])] ?? '') : '';
        $get = fn ($k) => $v[$k] ?? '';

        return match (true) {
            $table === 'deposits' && $verb === 'insert' => 'Recorded a deposit of '.$kes($get('amount')).' from '.$name('money_sources', $get('source_id')).' into '.$name('money_accounts', $get('account_id')).($get('from_drawer') ? ', taken from the cash drawer' : ''),
            $table === 'deposits' && isset($v['reversed_at']) => "Reversed deposit #$id. Reason: ".$get('reverse_reason'),
            $table === 'deposits' && isset($v['confirmed_at']) => "Confirmed deposit #$id",
            $table === 'shifts' && $verb === 'insert' => 'Opened a shift with '.$kes($get('opening')).' in the drawer',
            $table === 'shifts' => 'Closed the shift. Expected '.$kes($get('expected')).', counted '.$kes($get('counted')).', difference '.$kes((float) $get('counted') - (float) $get('expected')).($get('note') ? '. Note: '.$get('note') : ''),
            $table === 'cash_outs' => ($get('type') === 'withdrawal' ? 'Owner withdrew ' : 'Paid out ').$kes($get('amount')).' from the drawer: '.$get('note'),
            $table === 'expenses' && $verb === 'insert' => 'Added an expense: '.$get('category').', '.$kes($get('amount')).' to '.$get('payee'),
            $table === 'expenses' && isset($v['voided_at']) => "Voided expense #$id",
            $table === 'expenses' => 'Updated the amount paid on an expense',
            $table === 'expense_payments' => 'Paid '.$kes($get('amount')).' on expense #'.$get('expense_id').' by '.$get('method'),
            $table === 'supplier_payments' => 'Paid a supplier '.$kes($get('amount')).' by '.$get('method').' for invoice record #'.$get('purchase_id'),
            $table === 'recurring_expenses' && $verb === 'insert' => 'Set up a recurring expense: '.$get('category').', '.$kes($get('amount')).' '.$get('frequency'),
            $table === 'recurring_expenses' && isset($v['active']) => $get('active') ? 'Resumed a recurring expense' : 'Paused a recurring expense',
            $table === 'recurring_expenses' => 'Recurring expense schedule updated',
            $table === 'role_has_permissions' => ($verb === 'delete' ? 'Removed' : 'Updated').' role access permissions',
            $table === 'model_has_roles' => ($verb === 'delete' ? 'Removed' : 'Assigned').' a user role',
            default => ucfirst("$verb on ".str_replace('_', ' ', $table)),
        };
    }
}
