<div class="flex flex-col items-center px-6 py-16 text-center">
    <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon :name="$icon ?? 'users'" class="size-6" /></span>
    <h2 class="mt-4 font-semibold text-slate-900">{{ $title }}</h2>
    <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $filtered ? 'Nothing matches your search. Try a different term or clear the filters.' : $hint }}</p>
    @if ($filtered)
        <x-ui.button variant="secondary" class="mt-5" :href="$clear">Clear filters</x-ui.button>
    @endif
</div>
