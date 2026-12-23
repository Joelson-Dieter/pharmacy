@extends('admin.layout')
@section('content')
    @php
        $port = in_array(request()->getPort(), [80, 443]) ? '' : ':'.request()->getPort();
        $url = request()->getScheme().'://'.($client->domains->first()?->domain).$port;
        $status = $client->status ?? 'active';
    @endphp
    <div class="rounded-xl bg-white p-4">
        <h1 class="text-xl font-bold text-brand">{{ $client->name }}</h1>
        <p><a href="{{ $url }}" target="_blank" class="underline">{{ $url }}</a></p>
        <p>Status: {{ ucfirst($status) }} | Users: {{ $users }} | Last sale: {{ $lastSale ?? 'none' }} | Paid until: {{ $client->paid_until ?? '-' }}</p>
        <p>Owners: {{ $owners->join(', ') ?: '-' }}</p>
        @if ($status !== 'incomplete')
            <form method="POST" action="/admin/clients/{{ $client->id }}/status" onsubmit="return confirm('Change this client status?')">
                @csrf <button class="mt-2 rounded-lg border border-red-600 px-4 py-1 text-red-600">{{ $status === 'suspended' ? 'Reactivate' : 'Suspend' }}</button>
            </form>
        @endif
    </div>
    <form method="POST" action="/admin/clients/{{ $client->id }}" class="grid gap-3 rounded-xl bg-white p-4 md:grid-cols-2">
        @csrf
        @foreach (['name' => 'Pharmacy name', 'contact' => 'Contact person', 'phone' => 'Phone', 'email' => 'Email', 'county' => 'County', 'plan' => 'Plan', 'fee' => 'Monthly fee', 'notes' => 'Notes'] as $f => $label)
            <label>{{ $label }} <input name="{{ $f }}" value="{{ $client->$f }}"></label>
        @endforeach
        <button class="rounded-lg bg-brand py-2 text-white md:col-span-2">Save details</button>
    </form>
    <form method="POST" action="/admin/clients/{{ $client->id }}/payments" class="grid gap-3 rounded-xl bg-white p-4 md:grid-cols-4">
        @csrf
        <input type="number" step="0.01" name="amount" placeholder="Subscription amount" required>
        <input name="reference" placeholder="Reference" required>
        <label>Paid until <input type="date" name="paid_until" required></label>
        <button class="rounded-lg bg-brand text-white">Record payment</button>
        @foreach ($payments as $p)
            <p class="md:col-span-4">{{ $p->created_at }} | KES {{ number_format($p->amount, 2) }} | {{ $p->reference }} | to {{ $p->paid_until }}</p>
        @endforeach
    </form>
    <form method="POST" action="/admin/clients/{{ $client->id }}/owner" class="grid gap-3 rounded-xl bg-white p-4 md:grid-cols-3">
        @csrf
        <input type="email" name="email" placeholder="Owner email" required>
        <input type="password" name="password" placeholder="New password (10+)" autocomplete="new-password" required>
        <button class="rounded-lg bg-brand text-white">{{ $status === 'incomplete' ? 'Retry setup' : 'Reset owner password' }}</button>
    </form>
@endsection
