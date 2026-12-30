@php
    $payer = \Illuminate\Support\Facades\DB::table('till_payments')->where('sale_id', $saleId)->value('name');
    if (! $payer) {
        $phone = \Illuminate\Support\Facades\DB::table('mpesa_requests')->where('sale_id', $saleId)->value('phone');
        if ($phone) $payer = \App\Models\Customer::where('phone', 'like', '%'.substr($phone, -9))->value('name');
    }
@endphp
@if ($payer) <p>Paid by: {{ $payer }}</p> @endif
