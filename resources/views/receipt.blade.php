<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt #{{ $sale->id }}</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        body { width: 72mm; margin: 0 auto; padding: 4mm 0; font: 12px monospace; }
        table { width: 100%; border-collapse: collapse; }
        td:last-child { text-align: right; }
        h2, p.c { text-align: center; margin: 4px 0; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    @include('partials.letterhead')
    <p class="c">@if ($sale->original_sale_id) <b>CREDIT NOTE</b><br>For receipt #{{ $sale->original_sale_id }}: {{ $sale->reason }}<br> @endif No. {{ $sale->id }}<br>{{ $sale->created_at->timezone('Africa/Nairobi')->format('d M Y H:i') }}<br>Served by {{ $sale->user->name }}</p>
    <hr>
    <table>
        @foreach ($sale->items->groupBy('product_id') as $items)
            <tr>
                <td>{{ $items->first()->product->name }}<br>{{ $items->sum('quantity') }} x {{ number_format($items->first()->unit_price, 2) }}</td>
                <td>{{ number_format($items->sum('quantity') * $items->first()->unit_price, 2) }}</td>
            </tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td><b>TOTAL</b></td><td><b>KES {{ number_format($sale->total, 2) }}</b></td></tr>
        @if ($sale->cash > 0) <tr><td>Cash</td><td>{{ number_format($sale->cash + $sale->change_given, 2) }}</td></tr> @endif
        @if ($sale->mpesa > 0) <tr><td>{{ $sale->is_pochi ? 'Pochi' : 'M-Pesa' }} {{ $sale->mpesa_code }}</td><td>{{ number_format($sale->mpesa, 2) }}</td></tr> @endif
        @if ($sale->credit > 0) <tr><td>On credit</td><td>{{ number_format($sale->credit, 2) }}</td></tr> @endif <tr><td>Change</td><td>{{ number_format($sale->change_given, 2) }}</td></tr>
    </table>
    @include('partials.payer', ['saleId' => $sale->id]) @include('partials.vat')
    <p class="c">{{ \Illuminate\Support\Facades\DB::table('pharmacy_details')->value('receipt_footer') }}</p>
    <button onclick="window.print()">Print</button>
</body>
</html>







