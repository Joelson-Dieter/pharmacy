<form wire:submit="save" class="max-w-md space-y-3 rounded-xl bg-white p-6">
    <h1 class="text-xl font-semibold text-brand">Change password</h1>
    @if ($message) <p class="text-green-700">{{ $message }}</p> @endif
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach
    @foreach (['current' => 'Current password', 'password' => 'New password', 'password_confirmation' => 'Repeat new password'] as $f => $label)
        <input type="password" wire:model="{{ $f }}" placeholder="{{ $label }}" class="w-full rounded-lg border border-slate-300 p-2">
    @endforeach
    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-white">Save</button>
</form>
