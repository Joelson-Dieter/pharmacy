<div class="relative w-full min-w-0 max-w-md" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <input type="search" wire:model.live.debounce.300ms="term" @focus="open = true" @input="open = true"
           placeholder="Search medicines, customers..." class="w-full rounded-lg border border-slate-300 px-4 py-2">

    @if (trim($term) !== '')
        <div x-show="open" class="absolute left-0 right-0 z-50 mt-1 max-h-96 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl">
            @forelse ($results as [$type, $label, $url])
                <a href="{{ $url }}" class="flex justify-between gap-3 border-b border-slate-100 px-4 py-2 text-sm hover:bg-slate-100">
                    <span>{{ $label }}</span>
                    <span class="text-brand">{{ $type }}</span>
                </a>
            @empty
                <p class="px-4 py-2 text-sm text-slate-500">{{ strlen(trim($term)) < 2 ? 'Keep typing...' : 'Nothing found.' }}</p>
            @endforelse
        </div>
    @endif
</div>
