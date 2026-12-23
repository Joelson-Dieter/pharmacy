@extends('admin.layout')
@section('content')
    <form method="POST" action="/admin/login" class="mx-auto max-w-sm space-y-3 rounded-xl bg-white p-6">
        @csrf
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button class="w-full rounded-lg bg-brand py-2 text-white">Sign in</button>
    </form>
@endsection
