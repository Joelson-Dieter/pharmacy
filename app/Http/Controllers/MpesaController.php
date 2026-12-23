<?php
namespace App\Http\Controllers;

use App\Models\MpesaSetting;
use App\Services\Mpesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MpesaController extends Controller
{
    public function edit() { return view('mpesa', ['s' => MpesaSetting::first()]); }

    public function update(Request $request)
    {
        $data = $request->validate(['environment' => 'required|in:sandbox,live', 'shortcode' => 'required|digits_between:5,8',
            'till' => 'required_if:environment,live|nullable|digits_between:5,8', 'public_url' => 'nullable|url|starts_with:https://',
            'consumer_key' => 'nullable|string', 'consumer_secret' => 'nullable|string', 'passkey' => 'nullable|string']);
        foreach (['consumer_key', 'consumer_secret', 'passkey'] as $f) if (empty($data[$f])) unset($data[$f]);
        MpesaSetting::first()->update($data);
        return back()->with('message', 'M-Pesa settings saved.');
    }

    public function callback(Request $request, $token)
    {
        abort_unless(hash_equals(MpesaSetting::first()->token, $token), 404);
        $data = $request->input('Body.stkCallback', []);
        $row = DB::table('mpesa_requests')->where('checkout_id', $data['CheckoutRequestID'] ?? '')->first();
        if ($row) {
            $receipt = collect($data['CallbackMetadata']['Item'] ?? [])->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? null;
            Mpesa::refresh($row, $receipt);
        }
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
