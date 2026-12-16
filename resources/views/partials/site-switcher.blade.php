{{-- Current site, in the top header of site pages; accounts with several sites can switch (.NET SetSite). --}}
@php
    $sites = auth()->user()->accessibleSites()->get(['id', 'siteNum', 'siteName']);
    $current = $sites->firstWhere('id', auth()->user()->site);
@endphp
@if ($sites->count() > 1)
    <form method="POST" action="{{ route('current-site') }}" class="flex min-w-0 items-center gap-2" data-site-switcher>
        @csrf
        @method('PUT')
        <label for="current-site" class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500"><x-ui.icon name="building" class="size-4" /><span class="sr-only sm:not-sr-only">Site</span></label>
        <select id="current-site" name="site" class="field-input w-60 max-w-full py-1.5 sm:w-80" onchange="this.form.requestSubmit()">
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected($site->id === auth()->user()->site)>{{ $site->label() }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="text-xs font-medium text-brand-700 underline">Change</button></noscript>
    </form>
@elseif ($current)
    <p class="flex items-center gap-1.5 text-sm text-slate-600" data-site-current>
        <x-ui.icon name="building" class="size-4 text-slate-400" /><span class="sr-only">Site:</span>{{ $current->label() }}
    </p>
@endif
