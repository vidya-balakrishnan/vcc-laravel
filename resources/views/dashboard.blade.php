<x-layouts.app title="Dashboard">
    @php
        $user = auth()->user();
        $modules = \App\Http\Navigation::main($user);
        $administration = \App\Http\Navigation::administration($user);
        $site = $user->homeSite;
        $siteCount = $user->accessibleSites()->count();
        $siteAccounts = $user->type === \App\Domain\Users\UserType::Client ? $user->currentSiteAccounts() : [];
    @endphp
    <x-ui.page-header :title="'Welcome back, ' . ($user->fname ?: $user->username)" description="Everything you can open in the VCC Portal, in the same order as the menu." />

    <section aria-labelledby="dashboard-modules-heading" id="dashboard-modules">
        <h2 id="dashboard-modules-heading" class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Portal</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($modules as $item)
                @include('partials.dashboard-card', ['item' => $item])
            @endforeach
        </div>
    </section>

    @if ($administration !== [])
        <section aria-labelledby="dashboard-administration-heading" id="dashboard-administration" class="mt-10">
            <h2 id="dashboard-administration-heading" class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Administration</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($administration as $item)
                    @include('partials.dashboard-card', ['item' => $item])
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="dashboard-account-heading" class="mt-10 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <h2 id="dashboard-account-heading" class="sr-only">Your site and account</h2>
        <div class="card p-5" id="dashboard-site">
            <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-ui.icon name="building" /></span>
            <h3 class="mt-4 font-semibold text-slate-900">Current site</h3>
            @if ($site)
                <p class="mt-1 text-lg font-semibold text-brand-700">{{ $site->label() }}</p>
                <dl class="mt-2 space-y-1 text-sm text-slate-500">
                    <div class="flex gap-2"><dt>Time zone:</dt><dd class="text-slate-700">{{ $site->tz ?: 'Not set' }}</dd></div>
                    <div class="flex gap-2"><dt>Phone system:</dt><dd class="text-slate-700">{{ $site->isMotion ? 'Motion' : 'XCALLY' }}</dd></div>
                    @if ($siteAccounts !== [])
                        <div class="flex gap-2"><dt class="shrink-0">{{ str('Account')->plural(count($siteAccounts)) }}:</dt><dd class="flex flex-wrap gap-1">
                            @foreach (array_slice($siteAccounts, 0, 6) as $account)<x-ui.badge color="brand" class="font-mono">{{ $account }}</x-ui.badge>@endforeach
                            @if (count($siteAccounts) > 6)<x-ui.badge>+{{ number_format(count($siteAccounts) - 6) }} more</x-ui.badge>@endif
                        </dd></div>
                    @endif
                </dl>
                @if ($siteCount > 1)
                    <p class="mt-3 text-xs text-slate-500">You have access to {{ $siteCount }} sites. Switch site from the header of any site page, such as Calls.</p>
                @endif
            @else
                <p class="mt-1 text-sm text-slate-500">Your account has no site yet. Ask a System Admin to assign one.</p>
            @endif
        </div>
        <div class="card p-5">
            <span class="flex size-10 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-ui.icon name="id" /></span>
            <h3 class="mt-4 font-semibold text-slate-900">Your account</h3>
            <dl class="mt-2 space-y-1 text-sm text-slate-500">
                <div class="flex gap-2"><dt>Username:</dt><dd class="font-mono text-slate-700">{{ $user->username }}</dd></div>
                <div class="flex gap-2"><dt>Role:</dt><dd class="text-slate-700">{{ $user->type?->label() ?? 'Unknown' }}</dd></div>
                <div class="flex gap-2"><dt>Sign-in:</dt><dd class="text-slate-700">{{ $user->LDAP ? 'Network (Active Directory)' : 'Portal password' }}</dd></div>
            </dl>
            @unless ($user->LDAP)
                <x-ui.button variant="secondary" size="sm" class="mt-4" icon="key" :href="route('password.edit')">Change password</x-ui.button>
            @endunless
        </div>
        @if (config('vcc.legacy_url'))
            <div class="card border-dashed p-5">
                <span class="flex size-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><x-ui.icon name="external" /></span>
                <h3 class="mt-4 font-semibold text-slate-900">Legacy portal</h3>
                <p class="mt-1 text-sm text-slate-500">Screens that are not migrated yet are still in the legacy portal.</p>
                <x-ui.button variant="secondary" size="sm" class="mt-4" icon="external" :href="config('vcc.legacy_url')" target="_blank" rel="noopener">Open legacy portal</x-ui.button>
            </div>
        @endif
    </section>
</x-layouts.app>
