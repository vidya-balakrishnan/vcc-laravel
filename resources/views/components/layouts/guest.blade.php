@props(['title' => null])
<x-layouts.base :title="$title" class="h-full bg-white">
    <div class="flex min-h-full">
        {{-- Brand panel --}}
        <aside class="relative hidden w-[44%] max-w-xl overflow-hidden bg-brand-950 lg:flex lg:flex-col lg:justify-between">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,var(--color-brand-600),transparent_60%),radial-gradient(ellipse_at_bottom_right,var(--color-brand-800),transparent_55%)] opacity-90"></div>
            <svg class="absolute inset-0 size-full opacity-[0.07]" aria-hidden="true"><defs><pattern id="grid" width="32" height="32" patternUnits="userSpaceOnUse"><path d="M32 0H0v32" fill="none" stroke="white"/></pattern></defs><rect width="100%" height="100%" fill="url(#grid)"/></svg>

            <div class="relative px-12 pt-12">
                <div class="inline-flex rounded-xl bg-white px-4 py-2.5 shadow-lg shadow-brand-950/30">
                    <img src="{{ asset('images/logo.jpg') }}" alt="Answernet" class="h-9 w-auto">
                </div>
            </div>

            <div class="relative px-12">
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-200">Virtual Call Center</p>
                <h2 class="mt-3 text-4xl font-semibold leading-tight text-white">{{ config('vcc.name') }}</h2>
                <p class="mt-4 max-w-md text-base leading-relaxed text-brand-100/90">Call logs, recordings, reports and administration for Answernet call-center sites, in one secure place.</p>
                <ul class="mt-8 space-y-3 text-sm text-brand-50/90">
                    <li class="flex items-center gap-3"><span class="flex size-7 items-center justify-center rounded-lg bg-white/10"><x-ui.icon name="shield" class="size-4" /></span>Network (Active Directory) and portal sign-in</li>
                    <li class="flex items-center gap-3"><span class="flex size-7 items-center justify-center rounded-lg bg-white/10"><x-ui.icon name="building" class="size-4" /></span>Site-aware access for every team</li>
                    <li class="flex items-center gap-3"><span class="flex size-7 items-center justify-center rounded-lg bg-white/10"><x-ui.icon name="lock" class="size-4" /></span>Sessions protected end to end</li>
                </ul>
            </div>

            <p class="relative px-12 pb-10 text-xs text-brand-200/70">&copy; {{ now()->year }} Answernet. Authorized use only.</p>
        </aside>

        {{-- Form panel --}}
        <main class="flex flex-1 flex-col justify-center px-6 py-12 sm:px-12 lg:px-20">
            <div class="mx-auto w-full max-w-sm">
                <img src="{{ asset('images/logo.jpg') }}" alt="Answernet" class="mb-10 h-10 w-auto lg:hidden">
                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.base>
