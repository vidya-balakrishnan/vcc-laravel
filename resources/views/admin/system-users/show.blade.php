<x-layouts.app :title="$user->fullName()">
    <x-ui.page-header :title="$user->fullName() ?: $user->username" :back="['url' => route('admin.system-users.index'), 'label' => 'System Users']">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.system-users.edit', $user)" icon="pencil">Edit</x-ui.button>
            @can('delete', $user)
                <x-ui.button variant="danger" icon="trash" data-dialog-open="delete-user">Delete</x-ui.button>
                <x-ui.confirm-dialog id="delete-user" title="Delete System User?" :action="route('admin.system-users.destroy', $user)">
                    <strong class="font-medium text-slate-900">{{ $user->fullName() }}</strong> ({{ $user->username }}) will lose access to the VCC Portal and reporting immediately. This cannot be undone.
                </x-ui.confirm-dialog>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-6 lg:col-span-1" aria-labelledby="profile-heading">
            <div class="flex flex-col items-center text-center">
                <x-ui.avatar :user="$user" size="lg" />
                <h2 id="profile-heading" class="mt-4 text-lg font-semibold text-slate-900">{{ $user->fullName() }}</h2>
                <p class="font-mono text-sm text-slate-500">{{ $user->username }}</p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <x-ui.badge color="brand" icon="shield">{{ $user->type?->label() }}</x-ui.badge>
                    @if ($user->LDAP)
                        <x-ui.badge color="violet" icon="directory">Network sign-in</x-ui.badge>
                    @else
                        <x-ui.badge icon="key">Portal password</x-ui.badge>
                    @endif
                </div>
            </div>

            <dl class="mt-6 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                <div class="flex items-center justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="mail" class="size-4" />Email</dt><dd class="truncate text-slate-900"><a href="mailto:{{ $user->email }}" class="hover:text-brand-700">{{ $user->email ?: '—' }}</a></dd></div>
                <div class="flex items-center justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="building" class="size-4" />Current site</dt><dd class="text-slate-900">{{ $user->homeSite?->label() ?? 'Not set' }}</dd></div>
                <div class="flex items-center justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="clock" class="size-4" />Last updated</dt><dd class="text-slate-900">{{ $user->modified?->format('M j, Y g:i A') ?? '—' }}</dd></div>
            </dl>
        </section>

        <section class="card lg:col-span-2" aria-labelledby="permissions-heading">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 id="permissions-heading" class="font-semibold text-slate-900">Permissions</h2>
                <p class="mt-0.5 text-sm text-slate-500">Areas of the admin portal this account can manage.</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($permissions as $permission)
                    @php($granted = $user->hasPermission($permission))
                    <li class="flex items-start gap-4 px-6 py-4">
                        <span @class(['mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full', 'bg-emerald-100 text-emerald-700' => $granted, 'bg-slate-100 text-slate-400' => ! $granted])>
                            <x-ui.icon :name="$granted ? 'check' : 'x'" class="size-3.5" />
                        </span>
                        <div class="flex-1">
                            <p @class(['text-sm font-medium', 'text-slate-900' => $granted, 'text-slate-500' => ! $granted])>{{ $permission->label() }}</p>
                            <p class="text-sm text-slate-500">{{ $permission->description() }}</p>
                        </div>
                        <span class="sr-only">{{ $granted ? 'Granted' : 'Not granted' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.app>
