@php
    $tools = [
        ['route' => route('tools.manuals'), 'icon' => 'book', 'title' => 'Manuals', 'text' => 'Guides for the portal, Motion and OpenAnswer.', 'show' => true, 'external' => false],
        ['route' => route('tools.videos'), 'icon' => 'play', 'title' => 'Training videos', 'text' => 'Short videos for agents and admins.', 'show' => $admin, 'external' => false],
        ['route' => route('tools.vcq-monitors'), 'icon' => 'list', 'title' => 'VCQ monitors', 'text' => 'Queue monitors for the call center.', 'show' => $admin, 'external' => false],
        ['route' => $legacyUrl . '/PaaUpload', 'icon' => 'download', 'title' => 'PAA upload', 'text' => 'Upload PAA files. Opens in the legacy portal.', 'show' => $admin && $legacyUrl !== '', 'external' => true],
        ['route' => $legacyUrl . '/ClearAgentCall', 'icon' => 'phone', 'title' => 'Clear agent call', 'text' => 'Clear a stuck agent call. Opens in the legacy portal.', 'show' => $admin && $legacyUrl !== '', 'external' => true],
    ];
@endphp
<x-layouts.app title="Tools">
    <x-ui.page-header title="Tools" description="Manuals, training and call-center utilities." />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($tools as $tool)
            @continue(! $tool['show'])
            <a href="{{ $tool['route'] }}" @if ($tool['external']) target="_blank" rel="noopener" @endif class="card group p-5 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
                <span class="flex items-start justify-between">
                    <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon :name="$tool['icon']" /></span>
                    @if ($tool['external'])<x-ui.icon name="external" class="size-4 text-slate-400" />@endif
                </span>
                <h2 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-700">{{ $tool['title'] }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $tool['text'] }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.app>
