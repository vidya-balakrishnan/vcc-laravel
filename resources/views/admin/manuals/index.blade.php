<x-layouts.app title="Manuals">
    <x-ui.page-header title="Manuals" description="PDF guides shown to clients and staff in the portal's Tools section.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.manuals.create')" icon="plus">Add manual</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @include('admin.manuals._tabs')

    <form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center" role="search">
        @include('admin.partials.search-box', ['value' => $filters['q'], 'placeholder' => 'Search title or description…'])
        <label for="audience" class="sr-only">Audience</label>
        <select id="audience" name="audience" class="field-input w-auto" onchange="this.form.requestSubmit()">
            <option value="">All audiences</option>
            @foreach ($audiences as $audience)
                <option value="{{ $audience->value }}" @selected($filters['audience'] === $audience)>{{ $audience->label() }}</option>
            @endforeach
        </select>
        <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
    </form>

    @php($total = $categories->sum(fn ($c) => $c->manuals->count()))
    @if ($total === 0)
        <div class="card">
            @include('admin.partials.empty-state', ['icon' => 'book', 'title' => 'No manuals found', 'hint' => 'Upload the first manual.', 'filtered' => $filters['q'] !== '' || $filters['audience'] !== null, 'clear' => route('admin.manuals.index')])
        </div>
    @endif

    <div class="space-y-6">
        @foreach ($categories as $category)
            @continue($category->manuals->isEmpty())
            <section class="card overflow-hidden" aria-labelledby="cat-{{ $category->anID }}">
                <h2 id="cat-{{ $category->anID }}" class="flex items-center justify-between border-b border-slate-200 bg-slate-50/80 px-6 py-3 text-sm font-semibold text-slate-900">
                    {{ $category->catName }}
                    <span class="text-xs font-normal text-slate-500">{{ $category->manuals->count() }} {{ str('manual')->plural($category->manuals->count()) }}</span>
                </h2>
                <ul class="divide-y divide-slate-100">
                    @foreach ($category->manuals as $manual)
                        <li class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-xs font-bold text-rose-600 ring-1 ring-rose-100">PDF</span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('manuals.open', $manual) }}" target="_blank" rel="noopener" class="font-medium text-slate-900 hover:text-brand-700">{{ $manual->name }}</a>
                                <p class="truncate text-sm text-slate-500">{{ $manual->description ?: 'No description' }}</p>
                            </div>
                            <x-ui.badge :color="match ($manual->type) { \App\Domain\Manuals\ManualAudience::Client => 'green', \App\Domain\Manuals\ManualAudience::Both => 'brand', \App\Domain\Manuals\ManualAudience::Leadership => 'violet', default => 'slate' }">{{ $manual->type?->label() ?? 'Unknown' }}</x-ui.badge>
                            <span class="hidden w-28 text-right text-xs text-slate-400 md:block">{{ $manual->modified?->format('M j, Y') }}</span>
                            <div class="flex items-center gap-1">
                                <x-ui.button variant="ghost" size="sm" icon="eye" :href="route('manuals.open', $manual)" target="_blank" rel="noopener">View</x-ui.button>
                                <x-ui.button variant="ghost" size="sm" icon="pencil" :href="route('admin.manuals.edit', $manual)">Edit</x-ui.button>
                                <x-ui.button variant="danger-ghost" size="sm" icon="trash" data-dialog-open="delete-manual-{{ $manual->anID }}" aria-label="Delete {{ $manual->name }}" />
                                <x-ui.confirm-dialog :id="'delete-manual-' . $manual->anID" title="Delete manual?" :action="route('admin.manuals.destroy', $manual)">
                                    “{{ $manual->name }}” and its PDF will be removed for everyone. This cannot be undone.
                                </x-ui.confirm-dialog>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.app>
