<x-layouts.app>
    <form method="POST" action="{{ route('mpesa') }}" class="max-w-xl space-y-3 rounded-xl bg-white p-6">
        @csrf
        <h1 class="text-xl font-semibold text-brand">M-Pesa till setup</h1>
        @if (session('message')) <p class="text-green-700">{{ session('message') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
        <select name="environment" class="w-full rounded-lg border border-slate-300 p-2">
            <option value="sandbox" @selected($s->environment === 'sandbox')>Sandbox (testing)</option>
            <option value="live" @selected($s->environment === 'live')>Live</option>
        </select>
        @foreach (['shortcode' => 'Store / head office number (sandbox: test shortcode)', 'till' => 'Till number', 'public_url' => 'Public https address (for local testing only)'] as $f => $label)
            <label class="block text-sm">{{ $label }} <input name="{{ $f }}" value="{{ old($f, $s->$f) }}" class="w-full rounded-lg border border-slate-300 p-2"></label>
        @endforeach
        @foreach (['consumer_key' => 'Consumer key', 'consumer_secret' => 'Consumer secret', 'passkey' => 'Passkey'] as $f => $label)
            <label class="block text-sm">{{ $label }} <input type="password" name="{{ $f }}" autocomplete="new-password" placeholder="{{ $s->$f ? 'Saved. Leave blank to keep' : '' }}" class="w-full rounded-lg border border-slate-300 p-2"></label>
        @endforeach
        <button class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
    </form>
</x-layouts.app>
