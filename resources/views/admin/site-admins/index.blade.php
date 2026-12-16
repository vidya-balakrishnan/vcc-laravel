<x-layouts.app title="Site Admins">
    <x-ui.page-header title="Site Admins" description="Administrators of a single call-center site.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.site-admins.create')" icon="user-plus">New Site Admin</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 p-4 md:flex-row md:items-center md:justify-between" role="search">
            @include('admin.partials.search-box', ['value' => $filters['q']])
            <div class="flex items-center gap-3">
                <label for="site-filter" class="sr-only">Site</label>
                <select id="site-filter" name="site" class="field-input w-auto min-w-48" onchange="this.form.requestSubmit()">
                    <option value="">All sites</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected($filters['site'] === $site->id)>{{ $site->label() }}</option>
                    @endforeach
                </select>
                <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            </div>
        </form>

        @if ($users->isEmpty())
            @include('admin.partials.empty-state', [
                'title' => 'No Site Admins found',
                'hint' => 'Create the first Site Admin to get started.',
                'filtered' => $filters['q'] !== '' || $filters['site'] !== null,
                'clear' => route('admin.site-admins.index'),
            ])
        @else
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-6">Name</th>
                            <th scope="col" class="hidden px-4 py-3 md:table-cell">Username</th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Site</th>
                            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Sign-in</th>
                            <th scope="col" class="px-4 py-3 sm:pr-6"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($users as $user)
                            <tr class="group transition hover:bg-slate-50/70">
                                <td class="max-w-0 px-4 py-3 sm:max-w-none sm:pl-6">
                                    <a href="{{ route('admin.site-admins.show', $user) }}" class="flex min-w-0 items-center gap-3">
                                        <x-ui.avatar :user="$user" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900 group-hover:text-brand-700">{{ $user->fullName() ?: '—' }}</span>
                                            <span class="block truncate text-slate-500">{{ $user->email }}</span>
                                            <span class="block truncate text-xs text-slate-400 sm:hidden">{{ $user->homeSite?->label() }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="hidden px-4 py-3 font-mono text-[13px] text-slate-600 md:table-cell">{{ $user->username }}</td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <x-ui.badge color="brand" icon="building">{{ $user->homeSite?->label() ?? 'No site' }}</x-ui.badge>
                                </td>
                                <td class="hidden px-4 py-3 lg:table-cell">
                                    @if ($user->LDAP)
                                        <x-ui.badge color="violet" icon="directory">Network</x-ui.badge>
                                    @else
                                        <x-ui.badge icon="key">Portal</x-ui.badge>
                                    @endif
                                </td>
                                <td class="w-px whitespace-nowrap px-4 py-3 sm:pr-6">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button variant="ghost" size="sm" :href="route('admin.site-admins.edit', $user)" icon="pencil" aria-label="Edit {{ $user->fullName() }}"><span class="hidden sm:inline">Edit</span></x-ui.button>
                                        @include('admin.partials.delete-button', ['action' => route('admin.site-admins.destroy', $user), 'compact' => true])
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination-footer', ['paginator' => $users, 'noun' => 'site admins'])
        @endif
    </div>
</x-layouts.app>
