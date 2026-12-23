<div class="space-y-4">
    <h1 class="text-2xl font-semibold text-brand">Settings</h1>
    @php $box = 'w-full rounded-lg border border-slate-300 p-2'; $btn = 'rounded-lg bg-brand px-4 py-2 text-white'; @endphp
    @if ($message) <p class="rounded-lg bg-green-100 p-3 text-green-800">{{ $message }}</p> @endif
    @foreach ($errors->all() as $e) <p class="text-sm text-red-600">{{ $e }}</p> @endforeach

    <div class="grid gap-4 lg:grid-cols-2">
        <a href="{{ route('profile') }}" class="rounded-xl bg-white p-4 font-semibold text-brand underline">Edit pharmacy profile and logo</a> <a href="{{ route('mpesa') }}" class="rounded-xl bg-white p-4 font-semibold text-brand underline">M-Pesa setup</a>

        <form wire:submit="saveUser" class="space-y-2 rounded-xl bg-white p-4">
            <h2 class="font-semibold text-brand">{{ $userId ? 'Edit staff' : 'Add staff' }}</h2>
            <input wire:model="name" placeholder="Name" class="{{ $box }}">
            <input wire:model="email" placeholder="Email" class="{{ $box }}">
            <select wire:model="role" @disabled($userId === auth()->id()) class="{{ $box }}">
                <option value="cashier">Cashier</option><option value="pharmacist">Pharmacist</option><option value="owner">Owner</option>
            </select>
            <input type="password" wire:model="password" placeholder="{{ $userId ? 'New password (leave blank to keep)' : 'Password (8+ characters)' }}" class="{{ $box }}">
            <button type="submit" class="{{ $btn }}">Save staff</button>
            <button type="button" wire:click="clear" class="underline">Clear</button>
        </form>
    </div>

    <div class="rounded-xl bg-white p-4 text-sm">
        @foreach ($users as $u)
            <p wire:key="u-{{ $u->id }}" class="flex flex-wrap gap-3 border-b border-slate-100 py-2">
                <span class="flex-1">{{ $u->name }} | {{ $u->email }} | {{ ucfirst($u->roles->first()?->name) }} | {{ $u->is_active ? 'Active' : 'Deactivated' }}</span>
                <button type="button" wire:click="edit({{ $u->id }})" class="text-brand underline">Edit</button>
                @if ($u->id !== auth()->id())
                    <button type="button" wire:click="toggle({{ $u->id }})" class="text-red-600 underline">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                @endif
            </p>
        @endforeach
    </div>

    <form wire:submit="saveAccess" class="space-y-2 rounded-xl bg-white p-4 text-sm">
        <h2 class="font-semibold text-brand">Role access</h2>
        @foreach (['pharmacist', 'cashier'] as $r)
            <div class="flex flex-wrap gap-4">
                <span class="w-24 font-semibold">{{ ucfirst($r) }}</span>
                @foreach (['sales', 'inventory', 'purchases', 'customers', 'banking'] as $p)
                    <label><input type="checkbox" wire:model="access.{{ $r }}" value="{{ $p }}"> {{ ucfirst($p) }}</label>
                @endforeach
            </div>
        @endforeach
        <button type="submit" class="{{ $btn }}">Save access</button>
    </form>
</div>


