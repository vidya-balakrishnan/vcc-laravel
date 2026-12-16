<x-layouts.app title="Sites">
    <x-ui.page-header title="Sites" description="Call-center sites and the databases the portal reads for each one.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.sites.create')" icon="plus">New Site</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between" role="search">
            <div class="relative w-full sm:max-w-sm">
                <label for="q" class="sr-only">Search sites</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-ui.icon name="search" class="size-4.5" /></span>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Search number or name…" class="field-input pl-10">
            </div>
            <p class="text-sm text-slate-500">{{ $sites->count() }} {{ str('site')->plural($sites->count()) }}</p>
        </form>

        @if ($sites->isEmpty())
            @include('admin.partials.empty-state', ['icon' => 'building', 'title' => 'No sites found', 'hint' => 'Add the first call-center site.', 'filtered' => $filters['q'] !== '', 'clear' => route('admin.sites.index')])
        @else
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-6">Site</th>
                            <th scope="col" class="hidden px-4 py-3 md:table-cell">Servers</th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Accounts</th>
                            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Status</th>
                            <th scope="col" class="px-4 py-3 sm:pr-6"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($sites as $site)
                            <tr class="group transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 sm:pl-6">
                                    <a href="{{ route('admin.sites.show', $site) }}" class="flex items-center gap-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 font-mono text-sm font-semibold text-brand-700 ring-1 ring-brand-100">{{ $site->siteNum }}</span>
                                        <span>
                                            <span class="block font-medium text-slate-900 group-hover:text-brand-700">{{ $site->siteName }}</span>
                                            <span class="block text-xs text-slate-500">{{ $site->tz ?: 'No time zone' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="hidden px-4 py-3 text-xs text-slate-600 md:table-cell">
                                    <span class="block"><span class="text-slate-400">XCally</span> <span class="font-mono">{{ $site->xcallyServer ?: '—' }}</span></span>
                                    <span class="block"><span class="text-slate-400">OA</span> <span class="font-mono">{{ $site->oaServer ?: '—' }}</span></span>
                                </td>
                                <td class="hidden px-4 py-3 text-slate-600 sm:table-cell">
                                    <a href="{{ route('admin.site-admins.index', ['site' => $site->id]) }}" class="hover:text-brand-700">{{ $site->site_admins_count }} site {{ str('admin')->plural((int) $site->site_admins_count) }}</a>
                                    <span class="block text-xs text-slate-400">{{ $site->clients_count }} {{ str('client')->plural((int) $site->clients_count) }}</span>
                                </td>
                                <td class="hidden px-4 py-3 lg:table-cell">
                                    <div class="flex flex-wrap gap-1">
                                        @if ($site->status !== false)<x-ui.badge color="green">Active</x-ui.badge>@else<x-ui.badge>Inactive</x-ui.badge>@endif
                                        @if ($site->isMotion)<x-ui.badge color="violet">Motion</x-ui.badge>@endif
                                    </div>
                                </td>
                                <td class="w-px whitespace-nowrap px-4 py-3 sm:pr-6">
                                    <x-ui.button variant="ghost" size="sm" :href="route('admin.sites.edit', $site)" icon="pencil" aria-label="Edit {{ $site->label() }}"><span class="hidden sm:inline">Edit</span></x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
