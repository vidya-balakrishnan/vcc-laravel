<x-layouts.app title="Training videos">
    <x-ui.page-header title="Training videos" description="Each video opens in a new tab." :back="['url' => route('tools.index'), 'label' => 'Tools']" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($videos as $video)
            <a href="{{ route('tools.videos.show', $video->value) }}" target="_blank" rel="noopener" class="card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600 ring-1 ring-rose-100 transition group-hover:bg-rose-600 group-hover:text-white"><x-ui.icon name="play" /></span>
                <span>
                    <span class="block font-semibold text-slate-900 group-hover:text-brand-700">{{ $video->title() }}</span>
                    <span class="block text-sm text-slate-500">Watch video</span>
                </span>
            </a>
        @endforeach
    </div>
</x-layouts.app>
