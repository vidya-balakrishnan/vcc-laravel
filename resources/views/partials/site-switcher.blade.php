{{-- Current site; accounts with several sites can switch (.NET SetSite). --}}
@php
    $sites = auth()->user()->accessibleSites()->get(['id', 'siteNum', 'siteName']);
    $current = $sites->firstWhere('id', auth()->user()->site);
@endphp
@if ($sites->count() > 1)
    <form method="POST" action="{{ route('current-site') }}" class="px-3" data-site-switcher>
        @csrf
        @method('PUT')
        <label for="current-site" class="px-0.5 pb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Site</label>
        <select id="current-site" name="site" class="w-full rounded-lg border-0 bg-white/10 py-2 pl-3 pr-8 text-sm text-white ring-1 ring-white/15 focus:ring-2 focus:ring-brand-400 [&>option]:text-slate-900" onchange="this.form.requestSubmit()">
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected($site->id === auth()->user()->site)>{{ $site->label() }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="mt-2 text-xs text-white underline">Change site</button></noscript>
    </form>
@elseif ($current)
    <div class="px-3">
        <p class="px-0.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Site</p>
        <p class="rounded-lg bg-white/5 px-3 py-2 text-sm text-slate-200">{{ $current->label() }}</p>
    </div>
@endif
