<x-layouts.app>
    <form method="POST" action="{{ route('profile') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <h1 class="text-2xl font-semibold text-brand">Pharmacy profile</h1>
        @if (session('message')) <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ session('message') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
        @if ($profile->licence_expires_on && $profile->licence_expires_on <= now()->addDays(60)->toDateString())
            <p class="rounded-lg bg-amber-100 p-3 text-amber-800">Premises licence expiry: {{ $profile->licence_expires_on }}. Please check renewal.</p>
        @endif

        <div class="rounded-xl bg-white p-4">
            <h2 class="font-semibold text-brand">Logo (PNG, JPG or WebP, up to 500 KB)</h2>
            @if ($profile->logo)
                <img src="{{ $profile->logo }}" alt="Logo" class="my-2 h-24 object-contain">
                <label class="block text-sm"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label>
            @endif
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="mt-2 text-sm">
        </div>

        @foreach (\App\Models\PharmacyDetail::SECTIONS as $title => $fields)
            <div class="rounded-xl bg-white p-4">
                <h2 class="mb-2 font-semibold text-brand">{{ $title }}</h2>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($fields as $f => $label)
                        <label class="text-sm">{{ $label }}
                            <input type="{{ $f === 'licence_expires_on' ? 'date' : 'text' }}" name="{{ $f }}" value="{{ old($f, $profile->$f) }}" class="w-full rounded-lg border border-slate-300 p-2">
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
        <button class="rounded-lg bg-brand px-6 py-2 text-white">Save profile</button>
    </form>
</x-layouts.app>
