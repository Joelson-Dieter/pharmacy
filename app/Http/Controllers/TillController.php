<?php
namespace App\Http\Controllers;

use App\Models\MpesaSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Http};

class TillController extends Controller
{
    private function settings($token)
    {
        $s = MpesaSetting::first();
        abort_unless(hash_equals($s->token, $token), 404);
        return $s;
    }

    public function validatePayment($token)
    {
        $this->settings($token);
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    public function confirm(Request $r, $token)
    {
        $s = $this->settings($token);
        $known = array_filter([$s->shortcode, $s->till]);
        $code = strtoupper((string) $r->input('TransID'));
        if (preg_match('/^[A-Z0-9]{10}$/', $code) && (float) $r->input('TransAmount') > 0
            && (! $known || in_array((string) $r->input('BusinessShortCode'), $known))) {
            DB::table('till_payments')->insertOrIgnore(['trans_id' => $code, 'amount' => (float) $r->input('TransAmount'),
                'name' => mb_substr(trim($r->input('FirstName').' '.$r->input('LastName')), 0, 150),
                'created_at' => now(), 'updated_at' => now()]);
        }
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    public function register()
    {
        $s = MpesaSetting::first();
        if (! $s->consumer_key || ! $s->shortcode) return back()->withErrors(['till' => 'Save the M-Pesa settings first.']);
        $base = $s->environment === 'live' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
        $url = rtrim($s->public_url ?: url('/'), '/');
        try {
            $token = Http::timeout(20)->withBasicAuth($s->consumer_key, $s->consumer_secret)
                ->get("$base/oauth/v1/generate?grant_type=client_credentials")->json('access_token');
            $res = Http::timeout(20)->withToken((string) $token)->post("$base/mpesa/c2b/v2/registerurl", [
                'ShortCode' => $s->shortcode, 'ResponseType' => 'Completed',
                'ConfirmationURL' => "$url/till/confirm/{$s->token}", 'ValidationURL' => "$url/till/validate/{$s->token}",
            ])->json() ?? [];
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['till' => 'Could not reach Safaricom.']);
        }
        if (($res['ResponseCode'] ?? null) === '0' || ($res['ResponseCode'] ?? null) === '00000000') return back()->with('message', 'Till registered.');
        return back()->withErrors(['till' => $res['errorMessage'] ?? $res['ResponseDescription'] ?? 'Registration failed.']);
    }
}
