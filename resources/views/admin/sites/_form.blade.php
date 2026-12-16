@php
    $editing = $site->exists;
    $sections = [
        ['XCally', 'Call platform database and the URLs used to play recordings.', [
            ['xcallyReplicationDatabase', 'Replication database', 'text'], ['xcallyServer', 'Server', 'text'],
            ['xcallyDatabase', 'Database', 'text'], ['xcallyUser', 'Database user', 'text'],
            ['xcallyPass', 'Database password', 'password'], null,
            ['xcallyURL', 'XCally URL', 'url'], ['xcallyURL2', 'Alternate recording URL', 'url'],
        ]],
        ['OpenAnswer (OA)', 'Message and account database for this site.', [
            ['oaReplicationDatabase', 'Replication database', 'text'], ['oaServer', 'Server', 'text'],
            ['oaDatabase', 'Database', 'text'], ['oaUser', 'Database user', 'text'],
            ['oaPass', 'Database password', 'password'],
        ]],
        ['Replication', 'Where the portal reads call data for this site.', [
            ['savccReplicationDatabase', 'SAVCC replication database', 'text'], ['slaveName', 'Slave name(s)', 'text'],
        ]],
    ];
@endphp

@include('admin.partials.form-errors')

<div class="space-y-6">
    <section class="card">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 class="font-semibold text-slate-900">Site</h2>
                <p class="mt-1 text-sm text-slate-500">The number and name appear everywhere sites are listed, and in reporting roles.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-[8rem_1fr] md:col-span-2">
                <x-ui.field name="siteNum" label="Number" :value="old('siteNum', $site->siteNum)" maxlength="3" inputmode="numeric" placeholder="099" required />
                <x-ui.field name="siteName" label="Name" :value="old('siteName', $site->siteName)" maxlength="100" required />
                <label class="flex items-center gap-3 sm:col-span-2">
                    <input type="hidden" name="isMotion" value="0">
                    <input type="checkbox" name="isMotion" value="1" class="size-4 rounded accent-brand-600" @checked(old('isMotion', $site->isMotion))>
                    <span class="text-sm text-slate-700"><span class="font-medium text-slate-900">Motion server</span> — this site runs on the Motion platform.</span>
                </label>
            </div>
        </div>
    </section>

    @foreach ($sections as [$title, $help, $fields])
        <section class="card">
            <div class="grid gap-6 p-6 md:grid-cols-3">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ $title }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $help }}</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 md:col-span-2">
                    @foreach ($fields as $field)
                        @if ($field === null)
                            <div class="hidden sm:block"></div>
                        @else
                            @php([$name, $label, $type] = $field)
                            @if ($type === 'password')
                                <x-ui.field :name="$name" type="password" :label="$label" autocomplete="new-password" :required="! $editing"
                                    :hint="$editing ? 'Stored securely and never shown. Leave blank to keep it.' : null" />
                            @else
                                <x-ui.field :name="$name" :type="$type" :label="$label" :value="old($name, $site->{$name})" :required="$name !== 'xcallyURL2'"
                                    :hint="match ($name) { 'xcallyURL' => 'A trailing / is added automatically.', 'xcallyURL2' => 'Leave blank to use the XCally URL.', default => null }" />
                            @endif
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach
</div>

@include('admin.partials.form-actions', ['cancel' => $editing ? route('admin.sites.show', $site) : route('admin.sites.index'), 'createLabel' => 'Create site'])
