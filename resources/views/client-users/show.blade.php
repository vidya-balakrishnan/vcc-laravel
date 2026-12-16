<x-layouts.app :title="$user->fullName()">
    <x-ui.page-header :title="$user->fullName() ?: $user->username" :back="['url' => route('client-users.index'), 'label' => 'Client Users']">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('client-users.edit', $user)" icon="pencil">Edit</x-ui.button>
            @include('admin.partials.delete-button', ['action' => route('client-users.destroy', $user), 'id' => 'delete-user'])
        </x-slot:actions>
    </x-ui.page-header>

    @unless ($access->directoryAvailable)
        <x-ui.alert type="warning" class="mb-6">Account names are unavailable right now (the site databases can't be reached), so raw account numbers are shown.</x-ui.alert>
    @endunless

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-6" aria-labelledby="profile-heading">
            <div class="flex flex-col items-center text-center">
                <x-ui.avatar :user="$user" size="lg" />
                <h2 id="profile-heading" class="mt-4 text-lg font-semibold text-slate-900">{{ $user->fullName() }}</h2>
                <p class="font-mono text-sm text-slate-500">{{ $user->username }}</p>
                <x-ui.badge color="brand" icon="building" class="mt-3">Client · {{ $user->homeSite?->label() }}</x-ui.badge>
            </div>
            <dl class="mt-6 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Email</dt><dd class="truncate text-slate-900">{{ $user->email ?: '—' }}</dd></div>
                @if ($user->LDAP)<div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Sign-in</dt><dd class="text-slate-900">Network (LDAP)</dd></div>@endif
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Last updated</dt><dd class="text-slate-900">{{ $user->modified?->format('M j, Y') ?? '—' }}</dd></div>
            </dl>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <section class="card" aria-labelledby="accounts-heading">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 id="accounts-heading" class="font-semibold text-slate-900">Accounts</h2>
                    <p class="mt-0.5 text-sm text-slate-500">The client sees calls for these accounts.</p>
                </div>
                <ul class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto">
                    @foreach ($access->pairs as $index => $pair)
                        <li class="flex items-center gap-3 px-6 py-3 text-sm">
                            <span class="font-mono text-slate-700">{{ $pair['account'] }}</span>
                            @if ($pair['accountName'])<span class="truncate text-slate-500">{{ $pair['accountName'] }}</span>@endif
                        </li>
                    @endforeach
                    @if ($access->pairs === [])<li class="px-6 py-6 text-center text-sm text-slate-500">No accounts.</li>@endif
                </ul>
            </section>

            <section class="card" aria-labelledby="permissions-heading">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 id="permissions-heading" class="font-semibold text-slate-900">Permissions</h2>
                </div>
                <ul class="grid gap-px bg-slate-100 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        @php($granted = $user->hasClientPermission($permission))
                        <li class="flex items-start gap-3 bg-white px-6 py-3">
                            <span @class(['mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full', 'bg-emerald-100 text-emerald-700' => $granted, 'bg-slate-100 text-slate-400' => ! $granted])><x-ui.icon :name="$granted ? 'check' : 'x'" class="size-3" /></span>
                            <span @class(['text-sm', 'text-slate-900 font-medium' => $granted, 'text-slate-500' => ! $granted])>{{ $permission->label() }}<span class="sr-only">: {{ $granted ? 'granted' : 'not granted' }}</span></span>
                        </li>
                    @endforeach
                    @if (count($permissions) % 2 === 1)<li class="hidden bg-white sm:block" aria-hidden="true"></li>@endif
                </ul>
                @if ($user->reportRoles() !== [])
                    <div class="border-t border-slate-200 px-6 py-4">
                        <h3 class="text-sm font-medium text-slate-700">Reports</h3>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($user->reportRoles() as $role)<x-ui.badge color="violet">{{ str($role)->after('PUB - ') }}</x-ui.badge>@endforeach
                        </div>
                    </div>
                @endif
                @if ($access->callTypes !== [])
                    <div class="border-t border-slate-200 px-6 py-4">
                        <h3 class="text-sm font-medium text-slate-700">Dispatch call types</h3>
                        <ul class="mt-2 space-y-1 text-sm text-slate-600">
                            @foreach ($access->callTypes as $callType)<li>{{ $callType['label'] }}</li>@endforeach
                        </ul>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
