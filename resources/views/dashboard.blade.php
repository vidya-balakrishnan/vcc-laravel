<x-layouts.app title="Dashboard">
    @php($user = auth()->user())
    <x-ui.page-header :title="'Welcome back, ' . ($user->fname ?: $user->username)" description="Here's what you can do in the new VCC Portal." />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @can('viewAny', \App\Models\User::class)
            <a href="{{ route('admin.system-users.index') }}" class="card group p-5 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
                <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon name="users" /></span>
                <h2 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-700">System Users</h2>
                <p class="mt-1 text-sm text-slate-500">Add, edit and remove System Admin accounts and their permissions.</p>
            </a>
        @endcan

        <div class="card p-5">
            <span class="flex size-10 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-ui.icon name="id" /></span>
            <h2 class="mt-4 font-semibold text-slate-900">Your account</h2>
            <dl class="mt-2 space-y-1 text-sm text-slate-500">
                <div class="flex gap-2"><dt>Username:</dt><dd class="font-mono text-slate-700">{{ $user->username }}</dd></div>
                <div class="flex gap-2"><dt>Role:</dt><dd class="text-slate-700">{{ $user->type?->label() ?? 'Unknown' }}</dd></div>
                <div class="flex gap-2"><dt>Sign-in:</dt><dd class="text-slate-700">{{ $user->LDAP ? 'Network (Active Directory)' : 'Portal password' }}</dd></div>
            </dl>
        </div>

        <div class="card border-dashed p-5 sm:col-span-2 xl:col-span-1">
            <span class="flex size-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><x-ui.icon name="clock" /></span>
            <h2 class="mt-4 font-semibold text-slate-900">More modules on the way</h2>
            <p class="mt-1 text-sm text-slate-500">Call logs, recordings, reports, sites and the other admin screens are still being migrated.</p>
            @if (config('vcc.legacy_url'))
                <x-ui.button variant="secondary" size="sm" class="mt-4" icon="external" :href="config('vcc.legacy_url')" target="_blank" rel="noopener">Open legacy portal</x-ui.button>
            @endif
        </div>
    </div>
</x-layouts.app>
