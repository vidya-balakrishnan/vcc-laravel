<x-layouts.app title="Multisite Clients">
    <x-ui.page-header title="Multisite Clients" description="Client logins that see accounts at more than one site.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.multisite-clients.create')" icon="user-plus">New Multisite Client</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 p-4 md:flex-row md:items-center md:justify-between" role="search">
            @include('admin.partials.search-box', ['value' => $filters['q']])
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
        </form>

        @if ($users->isEmpty())
            @include('admin.partials.empty-state', [
                'title' => 'No multisite clients found',
                'hint' => 'Create a client login that spans several sites.',
                'filtered' => $filters['q'] !== '',
                'clear' => route('admin.multisite-clients.index'),
            ])
        @else
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-6">Name</th>
                            <th scope="col" class="hidden px-4 py-3 md:table-cell">Username</th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Site accounts</th>
                            <th scope="col" class="px-4 py-3 sm:pr-6"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($users as $user)
                            @php($pairs = $user->siteAccounts()->pairs())
                            <tr class="group transition hover:bg-slate-50/70">
                                <td class="max-w-0 px-4 py-3 sm:max-w-none sm:pl-6">
                                    <a href="{{ route('admin.multisite-clients.show', $user) }}" class="flex min-w-0 items-center gap-3">
                                        <x-ui.avatar :user="$user" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900 group-hover:text-brand-700">{{ $user->fullName() ?: '—' }}</span>
                                            <span class="block truncate text-slate-500">{{ $user->email }}</span>
                                            <span class="block truncate text-xs text-slate-400 sm:hidden">{{ count($pairs) }} site {{ str('account')->plural(count($pairs)) }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="hidden px-4 py-3 font-mono text-[13px] text-slate-600 md:table-cell">{{ $user->username }}</td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <div class="flex max-w-md flex-wrap gap-1">
                                        @foreach (array_slice($pairs, 0, 4) as $pair)
                                            <x-ui.badge color="brand" title="Account {{ $pair->accountNumber }}">{{ $sites->get($pair->siteId)?->label() ?? "Site #{$pair->siteId}" }} · {{ $pair->accountNumber }}</x-ui.badge>
                                        @endforeach
                                        @if (count($pairs) > 4)
                                            <x-ui.badge>+{{ count($pairs) - 4 }} more</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="w-px whitespace-nowrap px-4 py-3 sm:pr-6">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button variant="ghost" size="sm" :href="route('admin.multisite-clients.edit', $user)" icon="pencil" aria-label="Edit {{ $user->fullName() }}"><span class="hidden sm:inline">Edit</span></x-ui.button>
                                        @include('admin.partials.delete-button', ['action' => route('admin.multisite-clients.destroy', $user), 'compact' => true])
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination-footer', ['paginator' => $users, 'noun' => 'clients'])
        @endif
    </div>
</x-layouts.app>
