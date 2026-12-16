<nav class="mb-6 flex gap-1 border-b border-slate-200" aria-label="Manuals sections">
    @foreach ([['admin.manuals.index', 'admin.manuals.*', 'Manuals', 'book'], ['admin.manual-categories.index', 'admin.manual-categories.*', 'Categories', 'menu']] as [$route, $pattern, $label, $icon])
        <a href="{{ route($route) }}" @class(['-mb-px flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition', 'border-brand-600 text-brand-700' => request()->routeIs($pattern), 'border-transparent text-slate-500 hover:text-slate-800' => ! request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif>
            <x-ui.icon :name="$icon" class="size-4" />{{ $label }}
        </a>
    @endforeach
</nav>
