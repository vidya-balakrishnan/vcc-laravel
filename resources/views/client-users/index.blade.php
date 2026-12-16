<x-layouts.app title="Client Users">
    <x-ui.page-header title="Client Users" :description="'Client logins at ' . $site->label() . '. Switch site in the sidebar to see another site.'">
        <x-slot:actions>
            <x-ui.button :href="route('client-users.create')" icon="user-plus">New Client User</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 p-4 md:flex-row md:items-center md:justify-between" role="search">
            @include('admin.partials.search-box', ['value' => $filters['q']])
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
        </form>

        @if ($users->isEmpty())
            @include('admin.partials.empty-state', [
                'title' => 'No client users found',
                'hint' => 'Create a client login for accounts at this site.',
                'filtered' => $filters['q'] !== '',
                'clear' => route('client-users.index'),
            ])
        @else
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-6">Name</th>
                            <th scope="col" class="hidden px-4 py-3 md:table-cell">Username</th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Accounts</th>
                            <th scope="col" class="px-4 py-3 sm:pr-6"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($users as $user)
                            @php($accounts = $user->currentSiteAccounts())
                            <tr class="group transition hover:bg-slate-50/70">
                                <td class="max-w-0 px-4 py-3 sm:max-w-none sm:pl-6">
                                    <a href="{{ route('client-users.show', $user) }}" class="flex min-w-0 items-center gap-3">
                                        <x-ui.avatar :user="$user" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900 group-hover:text-brand-700">{{ $user->fullName() ?: '—' }}</span>
                                            <span class="block truncate text-slate-500">{{ $user->email }}</span>
                                            <span class="block truncate text-xs text-slate-400 sm:hidden">{{ count($accounts) }} {{ str('account')->plural(count($accounts)) }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="hidden px-4 py-3 font-mono text-[13px] text-slate-600 md:table-cell">{{ $user->username }}</td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <div class="flex max-w-md flex-wrap gap-1">
                                        @foreach (array_slice($accounts, 0, 4) as $account)
                                            <x-ui.badge color="brand" class="font-mono">{{ $account }}</x-ui.badge>
                                        @endforeach
                                        @if (count($accounts) > 4)
                                            <x-ui.badge>+{{ number_format(count($accounts) - 4) }} more</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="w-px whitespace-nowrap px-4 py-3 sm:pr-6">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button variant="ghost" size="sm" :href="route('client-users.edit', $user)" icon="pencil" aria-label="Edit {{ $user->fullName() }}"><span class="hidden sm:inline">Edit</span></x-ui.button>
                                        @include('admin.partials.delete-button', ['action' => route('client-users.destroy', $user), 'compact' => true])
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
