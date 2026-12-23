@extends('admin.layout')
@section('content')
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach (['Clients' => $clients->count(), 'Suspended' => $clients->where('status', 'suspended')->count(),
            'Incomplete' => $clients->where('status', 'incomplete')->count(),
            'Due within 14 days' => $clients->filter(fn ($c) => $c->paid_until && $c->paid_until <= now()->addDays(14)->toDateString())->count()] as $label => $n)
            <div class="rounded-xl bg-white p-4"><p class="text-sm">{{ $label }}</p><p class="text-2xl font-bold text-brand">{{ $n }}</p></div>
        @endforeach
    </div>
    <form method="POST" action="/admin/clients" class="grid gap-3 rounded-xl bg-white p-4 md:grid-cols-2">
        @csrf
        <h2 class="font-semibold text-brand md:col-span-2">New pharmacy</h2>
        <input name="name" value="{{ old('name') }}" placeholder="Pharmacy name" required>
        <input name="id" value="{{ old('id') }}" placeholder="Web address: lowercase, no spaces" required>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Owner email" required>
        <input type="password" name="password" placeholder="Temporary password (10+)" autocomplete="new-password" required>
        @if (config('saas.manual_db'))
            <input name="domain" value="{{ old('domain') }}" placeholder="Client domain, e.g. drugnet.co.ke" required>
            <input name="db_name" value="{{ old('db_name') }}" placeholder="Database name" required>
            <input name="db_user" value="{{ old('db_user') }}" placeholder="Database user" required>
            <input type="password" name="db_password" placeholder="Database password" autocomplete="new-password">
        @endif
        <button class="rounded-lg bg-brand py-2 text-white md:col-span-2" onclick="setTimeout(() => this.disabled = true)">Create pharmacy</button>
    </form>
    <div class="rounded-xl bg-white p-4">
        @foreach ($clients as $c)
            <p class="flex flex-wrap justify-between gap-2 border-b border-slate-100 py-2">
                <span>{{ $c->name }} ({{ $c->id }})</span>
                <span>{{ ucfirst($c->status ?? 'active') }} | Paid until {{ $c->paid_until ?? '-' }}</span>
                <a href="/admin/clients/{{ $c->id }}" class="text-brand underline">Manage</a>
            </p>
        @endforeach
    </div>
@endsection

