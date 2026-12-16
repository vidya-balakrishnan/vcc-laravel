<x-layouts.app :title="$site->label()">
    <x-ui.page-header :title="$site->label()" :back="['url' => route('admin.sites.index'), 'label' => 'Sites']">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.sites.edit', $site)" icon="pencil">Edit</x-ui.button>
            @can('delete', $site)
                <x-ui.button variant="danger" icon="trash" data-dialog-open="delete-site">Delete</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @error('site')<x-ui.alert type="error" class="mb-6">{{ $message }}</x-ui.alert>@enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-6">
            <div class="flex items-center gap-4">
                <span class="flex size-14 items-center justify-center rounded-xl bg-brand-50 font-mono text-lg font-semibold text-brand-700 ring-1 ring-brand-100">{{ $site->siteNum }}</span>
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $site->siteName }}</h2>
                    <div class="mt-1 flex gap-1">
                        @if ($site->status !== false)<x-ui.badge color="green">Active</x-ui.badge>@else<x-ui.badge>Inactive</x-ui.badge>@endif
                        @if ($site->isMotion)<x-ui.badge color="violet">Motion</x-ui.badge>@endif
                    </div>
                </div>
            </div>
            <dl class="mt-6 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Time zone</dt><dd class="text-slate-900">{{ $site->tz ?: '—' }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Site admins</dt><dd><a class="text-brand-700 hover:underline" href="{{ route('admin.site-admins.index', ['site' => $site->id]) }}">{{ $site->site_admins_count }}</a></dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Clients</dt><dd class="text-slate-900">{{ $site->clients_count }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Slave name(s)</dt><dd class="font-mono text-slate-900">{{ $site->slaveName ?: '—' }}</dd></div>
            </dl>
        </section>

        <div class="space-y-6 lg:col-span-2">
            @foreach ([
                'XCally' => ['Replication database' => $site->xcallyReplicationDatabase, 'Server' => $site->xcallyServer, 'Database' => $site->xcallyDatabase, 'User' => $site->xcallyUser, 'Password' => $site->xcallyPass ? 'Stored (hidden)' : 'Not set', 'XCally URL' => $site->xcallyURL, 'Recording URL' => $site->xcallyURL2],
                'OpenAnswer (OA)' => ['Replication database' => $site->oaReplicationDatabase, 'Server' => $site->oaServer, 'Database' => $site->oaDatabase, 'User' => $site->oaUser, 'Password' => $site->oaPass ? 'Stored (hidden)' : 'Not set'],
                'SAVCC' => ['Replication database' => $site->savccReplicationDatabase],
            ] as $group => $values)
                <section class="card">
                    <h2 class="border-b border-slate-200 px-6 py-4 font-semibold text-slate-900">{{ $group }}</h2>
                    <dl class="grid gap-x-6 px-6 py-2 text-sm sm:grid-cols-2">
                        @foreach ($values as $label => $value)
                            <div class="py-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-0.5 break-all font-mono text-[13px] text-slate-900">{{ $value ?: '—' }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </div>

    @can('delete', $site)
        <dialog id="delete-site" aria-labelledby="delete-site-title" class="m-auto w-full max-w-md rounded-2xl bg-white p-0 text-left shadow-2xl" @if ($errors->has('confirm')) data-open-on-load @endif>
            <form method="POST" action="{{ route('admin.sites.destroy', $site) }}" class="p-6">
                @csrf
                @method('DELETE')
                <div class="flex gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600"><x-ui.icon name="warning" class="size-6" /></span>
                    <div class="flex-1">
                        <h2 id="delete-site-title" class="text-base font-semibold text-slate-900">Delete site {{ $site->label() }}?</h2>
                        <p class="mt-2 text-sm text-slate-600">This is only allowed when no client or Site Admin uses the site. System Admins on it move to another site. This cannot be undone.</p>
                        <x-ui.field name="confirm" :label="'Type ' . $site->siteNum . ' to confirm'" class="mt-4" autocomplete="off" inputmode="numeric" />
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-ui.button variant="secondary" data-dialog-close autofocus>Cancel</x-ui.button>
                    <x-ui.button variant="danger" type="submit" icon="trash" loading="Deleting…">Delete site</x-ui.button>
                </div>
            </form>
        </dialog>
    @endcan
</x-layouts.app>
