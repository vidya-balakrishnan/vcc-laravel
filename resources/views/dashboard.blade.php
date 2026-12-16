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
</x-layouts.app>
