<x-layouts.app :title="$user->fullName()">
    <x-ui.page-header :title="$user->fullName() ?: $user->username" :back="['url' => route('admin.site-admins.index'), 'label' => 'Site Admins']">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.site-admins.edit', $user)" icon="pencil">Edit</x-ui.button>
            @include('admin.partials.delete-button', ['action' => route('admin.site-admins.destroy', $user), 'id' => 'delete-user'])
        </x-slot:actions>
    </x-ui.page-header>

    <section class="card max-w-3xl p-6">
        <div class="flex items-center gap-4">
            <x-ui.avatar :user="$user" size="lg" />
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ $user->fullName() }}</h2>
                <p class="font-mono text-sm text-slate-500">{{ $user->username }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <x-ui.badge color="brand" icon="shield">Site Admin</x-ui.badge>
                    @if ($user->LDAP)
                        <x-ui.badge color="violet" icon="directory">Network sign-in</x-ui.badge>
                    @else
                        <x-ui.badge icon="key">Portal password</x-ui.badge>
                    @endif
                </div>
            </div>
        </div>
        <dl class="mt-6 grid gap-x-6 divide-y divide-slate-100 border-t border-slate-100 text-sm sm:grid-cols-2 sm:divide-y-0">
            <div class="py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="building" class="size-4" />Site</dt><dd class="mt-1 font-medium text-slate-900">{{ $user->homeSite?->label() ?? 'Not set' }}</dd></div>
            <div class="py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="mail" class="size-4" />Email</dt><dd class="mt-1 text-slate-900"><a href="mailto:{{ $user->email }}" class="hover:text-brand-700">{{ $user->email ?: '—' }}</a></dd></div>
            <div class="py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="clock" class="size-4" />Last updated</dt><dd class="mt-1 text-slate-900">{{ $user->modified?->format('M j, Y g:i A') ?? '—' }}</dd></div>
            <div class="py-3"><dt class="flex items-center gap-2 text-slate-500"><x-ui.icon name="book" class="size-4" />Reporting roles</dt><dd class="mt-1 text-slate-900">Answernet Default · {{ $user->homeSite?->label() }}</dd></div>
        </dl>
    </section>
</x-layouts.app>
