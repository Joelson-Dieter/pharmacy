<body style="font-family:sans-serif;max-width:700px;margin:20px auto">
    @include('partials.letterhead')
    <p>Purchase order PO-{{ $order->id }} to {{ $order->supplier->name }}, {{ $order->created_at->format('d M Y') }}</p>
    <table width="100%" border="1" cellpadding="6" style="border-collapse:collapse">
        <tr><th>Item</th><th>Packs</th><th>Cost per pack</th><th>Total</th></tr>
        @foreach ($order->items as $i)
            <tr><td>{{ $i->product->name }} (pack of {{ $i->product->pack_size }})</td><td>{{ $i->packs }}</td><td>{{ number_format($i->pack_cost, 2) }}</td><td>{{ number_format($i->packs * $i->pack_cost, 2) }}</td></tr>
        @endforeach
    </table>
    <p><b>Total: KES {{ number_format($order->items->sum(fn ($i) => $i->packs * $i->pack_cost), 2) }}</b></p>
</body>

