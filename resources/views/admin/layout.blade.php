<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System admin</title>
    @vite(['resources/css/app.css'])
    <style>input, textarea { border: 1px solid #cbd5e1; border-radius: .5rem; padding: .5rem; width: 100%; background: #fff }</style>
</head>
<body class="bg-slate-100 text-slate-800">
    <header class="flex justify-between bg-brand p-4 text-white">
        <a href="/admin" class="text-lg font-bold">PharmaPOS Admin</a>
        @if (! request()->is('admin/login'))
            <form method="POST" action="/admin/logout">@csrf <button>Logout</button></form>
        @endif
    </header>
    <main class="mx-auto max-w-5xl space-y-4 p-4">
        @if (session('message')) <p class="rounded-lg bg-green-100 p-3">{{ session('message') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-red-600">{{ $e }}</p> @endforeach
        @yield('content')
    </main>
</body>
</html>
