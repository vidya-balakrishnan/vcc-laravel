@if ($calls->lastPage() > 1)
    <nav class="flex items-center gap-1" aria-label="Pages">
        @php($link = fn (int $page) => route('calls.index', [...$query, 'page' => $page]))
        @if ($calls->page > 1)
            <a href="{{ $link(1) }}" class="pager-link" aria-label="First page">First</a>
            <a href="{{ $link($calls->page - 1) }}" class="pager-link" rel="prev" aria-label="Previous page"><x-ui.icon name="chevron-left" class="size-4" /></a>
        @endif
        <span class="px-2 text-sm text-slate-600">Page <span class="font-medium text-slate-900">{{ number_format($calls->page) }}</span> of {{ number_format($calls->lastPage()) }}</span>
        @if ($calls->page < $calls->lastPage())
            <a href="{{ $link($calls->page + 1) }}" class="pager-link" rel="next" aria-label="Next page"><x-ui.icon name="chevron-right" class="size-4" /></a>
            <a href="{{ $link($calls->lastPage()) }}" class="pager-link" aria-label="Last page">Last</a>
        @endif
    </nav>
@endif
