@if (\App\Models\PharmacyDetail::value('vat_registered'))
    <hr>
    <table>
        @foreach (\App\Models\SaleItem::breakdown(\App\Models\SaleItem::where('sale_id', $sale->id)) as $r)
            <tr><td>{{ $r->label }} (net {{ number_format($r->net, 2) }})</td><td>VAT {{ number_format($r->vat, 2) }}</td></tr>
        @endforeach
    </table>
@endif
