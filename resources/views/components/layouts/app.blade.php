@props(['title' => null])
@php
    $user = auth()->user();
    $navigation = [
        ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'dashboard', 'active' => 'dashboard'],
        ...\App\Http\Navigation::main($user),
    ];
    $administration = \App\Http\Navigation::administration($user);
    $showSite = ! request()->routeIs(...\App\Http\Navigation::SITELESS_ROUTES);
@endphp
<x-layouts.base :title="$title" class="h-full bg-slate-50 [.nav-open_&]:overflow-hidden">
    {{-- Mobile backdrop --}}
    <div class="fixed inset-0 z-30 hidden bg-slate-950/50 [.nav-open_&]:block lg:hidden" data-nav-close></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-68 -translate-x-full flex-col bg-brand-950 transition-[transform,width] duration-200 [.nav-open_&]:translate-x-0 lg:translate-x-0 lg:collapsed:w-17" id="sidebar" aria-label="Main navigation">
        <div class="flex h-16 items-center justify-between gap-3 border-b border-white/10 px-5 lg:collapsed:justify-center lg:collapsed:px-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3" title="{{ config('vcc.name') }}">
                <span class="flex rounded-lg bg-white px-2 py-1"><img src="{{ asset('images/logo.jpg') }}" alt="Answernet" class="h-6 w-auto lg:collapsed:h-5"></span>
                <span class="nav-text text-sm font-semibold tracking-wide text-white">{{ config('vcc.name') }}</span>
            </a>
            <button type="button" class="rounded-md p-1 text-slate-400 hover:text-white lg:hidden" data-nav-close aria-label="Close navigation"><x-ui.icon name="x" /></button>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div class="space-y-1">
                @foreach ($navigation as $item)
                    <a href="{{ route($item['route']) }}" class="nav-link" title="{{ $item['label'] }}" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                        <x-ui.icon :name="$item['icon']" class="size-5 text-slate-400" /><span class="nav-text">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>

            @if ($administration !== [])
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500 lg:collapsed:sr-only">Administration</p>
                    <div class="space-y-1">
                        @foreach ($administration as $item)
                            <a href="{{ route($item['route']) }}" class="nav-link" title="{{ $item['label'] }}" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                                <x-ui.icon :name="$item['icon']" class="size-5 text-slate-400" /><span class="nav-text">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (config('vcc.legacy_url'))
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500 lg:collapsed:sr-only">Legacy portal</p>
                    <a href="{{ config('vcc.legacy_url') }}" class="nav-link" target="_blank" rel="noopener" title="Other modules">
                        <x-ui.icon name="external" class="size-5 text-slate-400" /><span class="nav-text">Other modules</span>
                    </a>
                </div>
            @endif
        </nav>

        <div class="border-t border-white/10 p-3">
            <button type="button" class="nav-link mb-1 hidden w-full lg:flex" data-sidebar-toggle aria-controls="sidebar" aria-expanded="true" title="Collapse sidebar">
                <x-ui.icon name="chevron-double-left" class="size-5 text-slate-400 lg:collapsed:hidden" />
                <x-ui.icon name="chevron-double-right" class="hidden size-5 text-slate-400 lg:collapsed:block" />
                <span class="nav-text" data-sidebar-toggle-label>Collapse sidebar</span>
            </button>
            <div class="flex items-center gap-3 rounded-lg px-2 py-2 lg:collapsed:flex-col lg:collapsed:px-0">
                <x-ui.avatar :user="$user" size="sm" />
                <div class="min-w-0 flex-1 lg:collapsed:hidden">
                    <p class="truncate text-sm font-medium text-white">{{ $user->fullName() ?: $user->username }}</p>
                    <p class="truncate text-xs text-slate-400">{{ $user->type?->label() }}</p>
                </div>
                @unless ($user->LDAP)
                    <a href="{{ route('password.edit') }}" class="rounded-md p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="Change password" aria-label="Change password" @if (request()->routeIs('password.*')) aria-current="page" @endif>
                        <x-ui.icon name="key" class="size-5" />
                    </a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="Sign out" aria-label="Sign out">
                        <x-ui.icon name="logout" class="size-5" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="min-w-0 transition-[padding] duration-200 lg:pl-68 lg:collapsed:pl-17">
        {{-- Top bar: navigation button on small screens, site selector on site pages. --}}
        <header @class(['sticky top-0 z-20 flex h-14 items-center lg:h-16 gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8', 'lg:hidden' => ! $showSite])>
            <button type="button" class="-ml-1 rounded-md p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden" data-nav-open aria-label="Open navigation"><x-ui.icon name="menu" /></button>
            <span @class(['text-sm font-semibold text-slate-900 lg:hidden', 'hidden sm:inline' => $showSite])>{{ config('vcc.name') }}</span>
            @if ($showSite)
                <div class="ml-auto min-w-0">@include('partials.site-switcher')</div>
            @endif
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
            @if (session('status'))
                <x-ui.alert type="success" class="mb-6" data-autodismiss>{{ session('status') }}</x-ui.alert>
            @endif
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
