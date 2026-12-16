@php
    $editing = $user->exists;
    $oldPairs = old('pairs');
    $pairs = is_array($oldPairs)
        ? array_map(fn ($p) => ['siteId' => (int) ($p['site'] ?? 0), 'siteLabel' => $sites->firstWhere('id', (int) ($p['site'] ?? 0))?->label() ?? '', 'account' => (string) ($p['account'] ?? ''), 'accountName' => null], array_values($oldPairs))
        : ($access?->pairs ?? []);
    $granted = old('permissions', $editing
        ? array_map(fn ($p) => $p->value, array_filter($permissions, fn ($p) => $user->hasClientPermission($p)))
        : array_map(fn ($p) => $p->value, \App\Domain\Users\ClientPermission::defaults()));
    $selectedRoles = old('report_roles', $user->reportRoles());
    $selectedCallTypes = old('call_types', $user->callTypeSelection()->values());
    $callTypeLabels = collect($access?->callTypes ?? [])->pluck('label', 'value');
@endphp

@include('admin.partials.form-errors')

<div class="space-y-6">
    @include('admin.partials.account-details')
    @include('admin.partials.account-signin', ['allowDirectory' => false])

    {{-- Site accounts --}}
    <section class="card" aria-labelledby="pairs-heading"
        data-site-accounts
        data-accounts-url="{{ route('admin.sites.accounts', ['site' => '__SITE__']) }}">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 id="pairs-heading" class="font-semibold text-slate-900">Site accounts</h2>
                <p class="mt-1 text-sm text-slate-500">Pick a site, then one of its client accounts. The first one becomes the client's default site.</p>
            </div>
            <div class="space-y-4 md:col-span-2">
                <div class="grid gap-3 sm:grid-cols-[1fr_1.4fr_auto] sm:items-end">
                    <div>
                        <label for="pair-site" class="mb-1.5 block text-sm font-medium text-slate-700">Site</label>
                        <select id="pair-site" class="field-input" data-pair-site>
                            <option value="">Select a site…</option>
                            @foreach ($sites as $site)
                                <option value="{{ $site->id }}">{{ $site->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pair-account" class="mb-1.5 block text-sm font-medium text-slate-700">Account</label>
                        <input id="pair-account" class="field-input" list="pair-account-options" placeholder="Choose or type an account number" autocomplete="off" data-pair-account disabled>
                        <datalist id="pair-account-options"></datalist>
                    </div>
                    <x-ui.button variant="secondary" icon="plus" data-pair-add disabled>Add</x-ui.button>
                </div>
                <p class="text-xs text-slate-500" data-pair-status aria-live="polite"></p>

                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200" data-pair-list aria-label="Selected site accounts">
                    @foreach ($pairs as $i => $pair)
                        <li class="flex items-center gap-3 px-4 py-2.5 text-sm" data-pair>
                            <input type="hidden" name="pairs[{{ $i }}][site]" value="{{ $pair['siteId'] }}">
                            <input type="hidden" name="pairs[{{ $i }}][account]" value="{{ $pair['account'] }}">
                            <x-ui.badge color="brand" icon="building">{{ $pair['siteLabel'] }}</x-ui.badge>
                            <span class="font-mono text-slate-700">{{ $pair['account'] }}</span>
                            <span class="truncate text-slate-500">{{ $pair['accountName'] }}</span>
                            <button type="button" class="ml-auto rounded-md p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-pair-remove aria-label="Remove {{ $pair['account'] }}"><x-ui.icon name="x" class="size-4" /></button>
                        </li>
                    @endforeach
                    <li class="px-4 py-6 text-center text-sm text-slate-400" data-pair-empty @if ($pairs !== []) hidden @endif>No site accounts yet.</li>
                </ul>
                @error('pairs')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                @foreach ($errors->get('pairs.*') as $messages)<p class="text-xs font-medium text-rose-600">{{ $messages[0] }}</p>@endforeach
            </div>
        </div>
    </section>

    {{-- Permissions --}}
    <section class="card" aria-labelledby="permissions-heading">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 id="permissions-heading" class="font-semibold text-slate-900">Permissions</h2>
                <p class="mt-1 text-sm text-slate-500">What this client can do in the portal.</p>
            </div>
            <div class="space-y-6 md:col-span-2">
                <fieldset>
                    <legend class="sr-only">Permissions</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-slate-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->value }}" class="mt-0.5 size-4 rounded accent-brand-600" data-client-permission="{{ $permission->value }}" @checked(in_array($permission->value, $granted, true))>
                                <span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $permission->label() }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $permission->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('permissions')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </fieldset>

                {{-- Reports --}}
                <fieldset data-show-with-permission="reports" class="rounded-xl bg-slate-50 p-4">
                    <legend class="float-left mb-3 text-sm font-semibold text-slate-900">Reports</legend>
                    <div class="clear-both">
                        @if (! $reportCatalogAvailable)
                            <x-ui.alert type="warning" class="mb-3">The report list can't be loaded from Pentaho right now{{ config('services.pentaho.enabled') ? '' : ' (sync is turned off)' }}. Existing selections are kept.</x-ui.alert>
                        @endif
                        <div class="grid gap-2 sm:grid-cols-2">
                            @forelse ($reportRoles as $role)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="report_roles[]" value="{{ $role }}" class="size-4 rounded accent-brand-600" @checked(in_array($role, $selectedRoles, true))>
                                    {{ str($role)->after('PUB - ') }}
                                </label>
                            @empty
                                <p class="text-sm text-slate-500">No reports available.</p>
                            @endforelse
                        </div>
                        @foreach ($errors->get('report_roles.*') as $messages)<p class="mt-2 text-xs font-medium text-rose-600">{{ $messages[0] }}</p>@endforeach
                    </div>
                </fieldset>

                {{-- Dispatch call types --}}
                <fieldset data-show-with-permission="dispatch" class="rounded-xl bg-slate-50 p-4"
                    data-call-types data-call-types-url="{{ route('admin.multisite-clients.call-types') }}">
                    <legend class="float-left mb-3 text-sm font-semibold text-slate-900">Dispatch call types</legend>
                    <div class="clear-both space-y-2" data-call-type-list>
                        @foreach ($selectedCallTypes as $value)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="call_types[]" value="{{ $value }}" class="size-4 rounded accent-brand-600" checked>
                                {{ $callTypeLabels[$value] ?? $value }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-500" data-call-type-status aria-live="polite">Call types load for the site accounts above.</p>
                    @error('call_types')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    @foreach ($errors->get('call_types.*') as $messages)<p class="mt-2 text-xs font-medium text-rose-600">{{ $messages[0] }}</p>@endforeach
                </fieldset>
            </div>
        </div>
    </section>
</div>

@include('admin.partials.form-actions', [
    'cancel' => $editing ? route('admin.multisite-clients.show', $user) : route('admin.multisite-clients.index'),
    'createLabel' => 'Create client',
])
