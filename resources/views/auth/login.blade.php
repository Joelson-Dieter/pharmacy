<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | {{ tenant('name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-brand p-4">
    <form method="POST" action="/login" class="w-full max-w-sm space-y-4 rounded-xl bg-white p-8 text-slate-800 shadow-lg">
        @csrf
        @if ($logo = \App\Models\PharmacyDetail::value('logo')) <img src="{{ $logo }}" alt="" class="mx-auto h-20 object-contain"> @endif <h1 class="text-2xl font-bold text-brand">{{ tenant('name') }}</h1>

        @foreach ($errors->all() as $error)
            <p class="text-sm text-red-600">{{ $error }}</p>
        @endforeach

        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autofocus
               class="w-full rounded-lg border border-slate-300 px-4 py-2">

        <input type="password" name="password" placeholder="Password" required
               class="w-full rounded-lg border border-slate-300 px-4 py-2">

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember"> Remember me
        </label>

        <button type="submit" class="w-full rounded-lg bg-brand py-2 font-semibold text-white">Sign in</button>
    </form>
</body>
</html>
