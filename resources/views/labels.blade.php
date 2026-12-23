<body style="width:72mm;margin:0 auto;font:12px sans-serif">
    @foreach ($rx->items as $i)
        <div style="border-bottom:1px dashed #000;padding:8px 0;page-break-inside:avoid">
            <b>{{ tenant('name') }}</b><br>
            {{ $rx->patient }} | {{ now('Africa/Nairobi')->format('d M Y') }}<br>
            <b>{{ $i->product->name }}</b> x {{ $i->quantity }}<br>
            <span style="font-size:14px">{{ $i->instructions }}</span><br>
            Keep out of reach of children
        </div>
    @endforeach
</body>
