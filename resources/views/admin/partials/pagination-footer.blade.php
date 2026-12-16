<div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
    <p>Showing <span class="font-medium text-slate-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> of <span class="font-medium text-slate-700">{{ $paginator->total() }}</span> {{ $noun }}</p>
    {{ $paginator->onEachSide(1)->links('pagination::simple-tailwind') }}
</div>
