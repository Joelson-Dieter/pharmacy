<body style="font:11px sans-serif">
    @include('partials.letterhead')
    <h3>Controlled drugs register: {{ $product->name }} ({{ $from }} to {{ $to }})</h3>
    @include('partials.register-table')
    <p>Superintendent: ____________________ Date: ________</p>
</body>
