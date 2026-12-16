<x-layouts.app title="VCQ monitors">
    <x-ui.page-header title="VCQ monitors" :back="['url' => route('tools.index'), 'label' => 'Tools']" />
    <div class="card flex flex-col items-center px-6 py-16 text-center">
        <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon name="list" class="size-6" /></span>
        <h2 class="mt-4 font-semibold text-slate-900">No monitors yet</h2>
        <p class="mt-1 max-w-sm text-sm text-slate-500">VCQ monitors have not been set up. This page is a placeholder in the legacy portal as well.</p>
    </div>
</x-layouts.app>
