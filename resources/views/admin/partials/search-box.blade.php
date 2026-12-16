<div class="relative w-full md:max-w-sm">
    <label for="q" class="sr-only">Search</label>
    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-ui.icon name="search" class="size-4.5" /></span>
    <input id="q" name="q" type="search" value="{{ $value }}" placeholder="{{ $placeholder ?? 'Search name, username or email…' }}" class="field-input pl-10">
</div>
