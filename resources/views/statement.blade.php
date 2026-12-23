<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Statement</title>
<style>body{font:14px sans-serif;max-width:700px;margin:20px auto}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #ccc;padding:6px;text-align:left}</style></head>
<body>
    @include('partials.letterhead')
    <p>Statement for {{ $customer->name }} ({{ $customer->phone }})<br>Balance: <b>KES {{ number_format($customer->balance(), 2) }}</b></p>
    <h3>Credit sales</h3>
    <table>
        <tr><th>Date</th><th>Receipt</th><th>Amount</th><th>Paid</th><th>Due</th></tr>
        @foreach ($customer->sales()->where('credit', '>', 0)->oldest()->get() as $s)
            <tr><td>{{ $s->created_at->timezone('Africa/Nairobi')->format('d M Y') }}</td><td>#{{ $s->id }}</td><td>{{ number_format($s->credit, 2) }}</td><td>{{ number_format($s->credit_paid, 2) }}</td><td>{{ \Illuminate\Support\Carbon::parse($s->due_on)->format('d M Y') }}</td></tr>
        @endforeach
    </table>
    <h3>Payments</h3>
    <table>
        @foreach ($customer->repayments()->oldest()->get() as $r)
            <tr><td>{{ $r->created_at->timezone('Africa/Nairobi')->format('d M Y') }}</td><td>{{ $r->method }} {{ $r->mpesa_code }}</td><td>{{ number_format($r->amount, 2) }}</td></tr>
        @endforeach
    </table>
</body>
</html>

