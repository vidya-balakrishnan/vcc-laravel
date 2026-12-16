<x-layouts.app title="System Users">
    <x-ui.page-header title="System Users" description="System Admin accounts and what each one is allowed to manage.">
        <x-slot:actions>
            @can('create', [\App\Models\User::class, \App\Domain\Users\AccountKind::SystemAdmin])
                <x-ui.button :href="route('admin.system-users.create')" icon="user-plus">New System User</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="card overflow-hidden">
        {{-- Toolbar --}}
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 p-4 md:flex-row md:items-center md:justify-between" role="search">
            <div class="relative w-full md:max-w-sm">
                <label for="q" class="sr-only">Search users</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-ui.icon name="search" class="size-4.5" /></span>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Search name, username or email…" class="field-input pl-10">
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="direction" value="{{ $filters['direction'] }}">
            </div>
            <div class="flex items-center gap-3">
                <fieldset class="inline-flex rounded-lg bg-slate-100 p-1 text-sm font-medium">
                    <legend class="sr-only">Sign-in method</legend>
                    @foreach (['' => 'All', 'ldap' => 'Network', 'local' => 'Portal'] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="auth" value="{{ $value }}" class="peer sr-only" @checked($filters['auth'] === $value) onchange="this.form.requestSubmit()">
                            <span class="block rounded-md px-3 py-1.5 text-slate-600 transition peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            </div>
        </form>

        @if ($users->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon name="users" class="size-6" /></span>
                <h2 class="mt-4 font-semibold text-slate-900">No System Users found</h2>
                <p class="mt-1 max-w-sm text-sm text-slate-500">
                    @if ($filters['q'] !== '' || $filters['auth'] !== '')
                        Nothing matches your search. Try a different term or clear the filters.
                    @else
                        Create the first System Admin account to get started.
                    @endif
                </p>
                @if ($filters['q'] !== '' || $filters['auth'] !== '')
                    <x-ui.button variant="secondary" class="mt-5" :href="route('admin.system-users.index')">Clear filters</x-ui.button>
                @endif
            </div>
        @else
            @php
                $sortLink = function (string $column) use ($filters): string {
                    $direction = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
                    return request()->fullUrlWithQuery(['sort' => $column, 'direction' => $direction, 'page' => null]);
                };
                $ariaSort = fn (string $column): string => $filters['sort'] === $column ? ($filters['direction'] === 'asc' ? 'ascending' : 'descending') : 'none';
            @endphp
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-6" aria-sort="{{ $ariaSort('name') }}"><a href="{{ $sortLink('name') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Name <x-ui.icon name="sort" class="size-3.5" /></a></th>
                            <th scope="col" class="hidden px-4 py-3 md:table-cell" aria-sort="{{ $ariaSort('username') }}"><a href="{{ $sortLink('username') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Username <x-ui.icon name="sort" class="size-3.5" /></a></th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Sign-in</th>
                            <th scope="col" class="hidden px-4 py-3 xl:table-cell">Permissions</th>
                            <th scope="col" class="hidden px-4 py-3 lg:table-cell" aria-sort="{{ $ariaSort('modified') }}"><a href="{{ $sortLink('modified') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Updated <x-ui.icon name="sort" class="size-3.5" /></a></th>
                            <th scope="col" class="px-4 py-3 sm:pr-6"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($users as $user)
                            <tr class="group transition hover:bg-slate-50/70">
                                <td class="max-w-0 px-4 py-3 sm:max-w-none sm:pl-6">
                                    <a href="{{ route('admin.system-users.show', $user) }}" class="flex min-w-0 items-center gap-3">
                                        <x-ui.avatar :user="$user" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900 group-hover:text-brand-700">{{ $user->fullName() ?: '—' }}</span>
                                            <span class="block truncate text-slate-500">{{ $user->email }}</span>
                                            <span class="block truncate font-mono text-xs text-slate-400 md:hidden">{{ $user->username }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="hidden px-4 py-3 font-mono text-[13px] text-slate-600 md:table-cell">{{ $user->username }}</td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    @if ($user->LDAP)
                                        <x-ui.badge color="violet" icon="directory">Network</x-ui.badge>
                                    @else
                                        <x-ui.badge color="slate" icon="key">Portal</x-ui.badge>
                                    @endif
                                </td>
                                @php($granted = array_filter($permissions, fn ($p) => $user->hasPermission($p)))
                                <td class="hidden px-4 py-3 xl:table-cell">
                                    @if (count($granted) === count($permissions))
                                        <x-ui.badge color="green" icon="shield">All permissions</x-ui.badge>
                                    @elseif ($granted === [])
                                        <span class="text-xs text-slate-400">None</span>
                                    @else
                                        <div class="flex max-w-xs flex-wrap gap-1">
                                            @foreach ($granted as $permission)
                                                <x-ui.badge color="brand">{{ $permission->label() }}</x-ui.badge>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap px-4 py-3 text-slate-500 lg:table-cell">
                                    @if ($user->modified)<time datetime="{{ $user->modified->toIso8601String() }}" title="{{ $user->modified->format('M j, Y g:i A') }} UTC">{{ $user->modified->format('M j, Y') }}</time>@else — @endif
                                </td>
                                <td class="w-px whitespace-nowrap px-4 py-3 sm:pr-6">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button variant="ghost" size="sm" :href="route('admin.system-users.edit', $user)" icon="pencil" aria-label="Edit {{ $user->fullName() }}"><span class="hidden sm:inline">Edit</span></x-ui.button>
                                        @can('delete', $user)
                                            <x-ui.button variant="danger-ghost" size="sm" icon="trash" class="hidden sm:inline-flex" data-dialog-open="delete-{{ $user->id }}" aria-label="Delete {{ $user->fullName() }}"><span class="hidden sm:inline">Delete</span></x-ui.button>
                                            <x-ui.confirm-dialog :id="'delete-' . $user->id" title="Delete System User?" :action="route('admin.system-users.destroy', $user)">
                                                <strong class="font-medium text-slate-900">{{ $user->fullName() }}</strong> ({{ $user->username }}) will lose access to the VCC Portal and reporting immediately. This cannot be undone.
                                            </x-ui.confirm-dialog>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>Showing <span class="font-medium text-slate-700">{{ $users->firstItem() }}–{{ $users->lastItem() }}</span> of <span class="font-medium text-slate-700">{{ $users->total() }}</span> users</p>
                {{ $users->onEachSide(1)->links('pagination::simple-tailwind') }}
            </div>
        @endif
    </div>
</x-layouts.app>
