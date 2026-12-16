<x-layouts.app title="Manuals">
    <x-ui.page-header title="Manuals" description="Guides you can read in the portal. They open as PDFs in a new tab." :back="['url' => route('tools.index'), 'label' => 'Tools']" />

    @if ($categories->isEmpty())
        <div class="card flex flex-col items-center px-6 py-16 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon name="book" class="size-6" /></span>
            <h2 class="mt-4 font-semibold text-slate-900">No manuals yet</h2>
            <p class="mt-1 text-sm text-slate-500">Manuals for your account will appear here.</p>
        </div>
    @endif

    <div class="space-y-6">
        @foreach ($categories as $category)
            <section class="card overflow-hidden" aria-labelledby="manual-cat-{{ $category->anID }}">
                <h2 id="manual-cat-{{ $category->anID }}" class="border-b border-slate-200 bg-slate-50/80 px-6 py-3 text-sm font-semibold text-slate-900">{{ $category->catName }}</h2>
                <ul class="divide-y divide-slate-100">
                    @foreach ($category->manuals as $manual)
                        <li>
                            <a href="{{ route('manuals.open', $manual) }}" target="_blank" rel="noopener" class="group flex items-center gap-4 px-6 py-4 transition hover:bg-slate-50">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-xs font-bold text-rose-600 ring-1 ring-rose-100">PDF</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium text-slate-900 group-hover:text-brand-700">{{ $manual->name }}</span>
                                    @if ($manual->description)<span class="block text-sm text-slate-500">{{ $manual->description }}</span>@endif
                                </span>
                                <span class="flex items-center gap-1 text-sm font-medium text-brand-700">Open <x-ui.icon name="external" class="size-4" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.app>
