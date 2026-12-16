<x-layouts.app title="Manual categories">
    <x-ui.page-header title="Manuals" description="Categories group manuals in the portal, in the order shown here." />
    @include('admin.manuals._tabs')

    @error('category')<x-ui.alert type="error" class="mb-6">{{ $message }}</x-ui.alert>@enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card overflow-hidden lg:col-span-2" aria-labelledby="categories-heading">
            <h2 id="categories-heading" class="border-b border-slate-200 px-6 py-4 font-semibold text-slate-900">Categories</h2>
            <ol class="divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <li class="flex flex-wrap items-center gap-3 px-6 py-3">
                        <span class="w-6 text-right font-mono text-xs text-slate-400">{{ $loop->iteration }}</span>
                        <form method="POST" action="{{ route('admin.manual-categories.update', $category) }}" class="flex min-w-48 flex-1 items-center gap-2">
                            @csrf
                            @method('PUT')
                            <label for="cat-{{ $category->anID }}" class="sr-only">Name of {{ $category->catName }}</label>
                            <input id="cat-{{ $category->anID }}" name="catName" value="{{ $category->catName }}" maxlength="250" class="field-input py-1.5" required>
                            <x-ui.button type="submit" variant="ghost" size="sm" icon="check" aria-label="Save name of {{ $category->catName }}"><span class="sr-only">Save</span></x-ui.button>
                        </form>
                        <span class="w-20 text-right text-xs text-slate-500">{{ $category->manuals_count }} {{ str('manual')->plural($category->manuals_count) }}</span>
                        <div class="flex items-center gap-1">
                            @foreach (['up' => '↑', 'down' => '↓'] as $direction => $arrow)
                                <form method="POST" action="{{ route('admin.manual-categories.move', $category) }}">
                                    @csrf
                                    <input type="hidden" name="direction" value="{{ $direction }}">
                                    <button type="submit" class="rounded-md px-2 py-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900 disabled:opacity-30"
                                        @disabled(($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last))
                                        aria-label="Move {{ $category->catName }} {{ $direction }}">{{ $arrow }}</button>
                                </form>
                            @endforeach
                            <form method="POST" action="{{ route('admin.manual-categories.destroy', $category) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30"
                                    @disabled($category->manuals_count > 0) title="{{ $category->manuals_count > 0 ? 'Move or delete its manuals first' : 'Delete category' }}"
                                    aria-label="Delete {{ $category->catName }}" onclick="return confirm('Delete this category?')"><x-ui.icon name="trash" class="size-4" /></button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">No categories yet.</li>
                @endforelse
            </ol>
            @error('catName')<p class="border-t border-slate-200 px-6 py-3 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </section>

        <section class="card h-fit p-6" aria-labelledby="add-category-heading">
            <h2 id="add-category-heading" class="font-semibold text-slate-900">Add category</h2>
            <form method="POST" action="{{ route('admin.manual-categories.store') }}" class="mt-4 space-y-4">
                @csrf
                <x-ui.field name="catName" label="Name" maxlength="250" required id="new-category" />
                <x-ui.button type="submit" icon="plus" class="w-full">Add category</x-ui.button>
            </form>
        </section>
    </div>
</x-layouts.app>
