<?php
namespace App\Services;

use App\Models\MpesaSetting;
use Illuminate\Support\Facades\{DB, Http};
use RuntimeException;

class Mpesa
{
    private static function call($path, array $body)
    {
        $s = MpesaSetting::first();
        if (! $s->consumer_key || ! $s->passkey || ! $s->shortcode) throw new RuntimeException('M-Pesa is not set up.');
        $base = $s->environment === 'live' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
        $token = Http::timeout(20)->withBasicAuth($s->consumer_key, $s->consumer_secret)
            ->get("$base/oauth/v1/generate?grant_type=client_credentials")->json('access_token');
        if (! $token) throw new RuntimeException('Safaricom rejected the consumer key or secret.');
        $time = now('Africa/Nairobi')->format('YmdHis');

        return Http::timeout(20)->withToken($token)->post($base.$path, $body + [
            'BusinessShortCode' => $s->shortcode, 'Timestamp' => $time,
            'Password' => base64_encode($s->shortcode.$s->passkey.$time),
        ])->json() ?? [];
    }

    public static function push($phone, $amount)
    {
        $s = MpesaSetting::first();
        $till = $s->environment === 'live';
        $r = self::call('/mpesa/stkpush/v1/processrequest', [
            'TransactionType' => $till ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
            'PartyB' => $till ? $s->till : $s->shortcode,
            'Amount' => $amount, 'PartyA' => $phone, 'PhoneNumber' => $phone,
            'CallBackURL' => rtrim($s->public_url ?: url('/'), '/').'/mpesa/callback/'.$s->token,
            'AccountReference' => 'Pharmacy', 'TransactionDesc' => 'Sale',
        ]);
        if (($r['ResponseCode'] ?? null) !== '0') throw new RuntimeException($r['errorMessage'] ?? 'The prompt was not sent.');

        return DB::table('mpesa_requests')->insertGetId(['checkout_id' => $r['CheckoutRequestID'], 'phone' => $phone,
            'amount' => $amount, 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function refresh($row, $receipt = null)
    {
        $r = self::call('/mpesa/stkpushquery/v1/query', ['CheckoutRequestID' => $row->checkout_id]);
        $code = isset($r['ResultCode']) ? (string) $r['ResultCode'] : null;
        $update = ['updated_at' => now()];
        if ($receipt && $code === '0') $update['receipt'] = $receipt;
        if ($code !== null && $code !== '4999') {
            $update['status'] = $code === '0' ? 'paid' : 'failed';
            $update['result'] = $r['ResultDesc'] ?? null;
        }
        DB::table('mpesa_requests')->where('id', $row->id)->update($update);

        return DB::table('mpesa_requests')->find($row->id);
    }
}
