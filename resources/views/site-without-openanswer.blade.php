<x-layouts.app title="Not available for this site">
    <div class="card mx-auto mt-6 max-w-xl p-8 text-center">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-amber-50 text-amber-600"><x-ui.icon name="building" class="size-6" /></span>
        <h1 class="mt-4 text-lg font-semibold text-slate-900">Not available for {{ $site->label() }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $site->label() }} does not use OpenAnswer, so it has no On-Call lists or Minders. Choose another site at the top of the page, or go back to the dashboard.</p>
        <x-ui.button variant="secondary" class="mt-6" icon="home" :href="route('dashboard')">Dashboard</x-ui.button>
    </div>
</x-layouts.app>
