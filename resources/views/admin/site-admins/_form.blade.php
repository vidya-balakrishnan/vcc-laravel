@php($editing = $user->exists)
@include('admin.partials.form-errors')

<div class="space-y-6">
    @include('admin.partials.account-details')

    <section class="card" aria-labelledby="site-heading">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 id="site-heading" class="font-semibold text-slate-900">Site</h2>
                <p class="mt-1 text-sm text-slate-500">The call-center site this person administers. Reporting access follows the site.</p>
            </div>
            <div class="md:col-span-2">
                <label for="site" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-slate-700">Site <span class="text-rose-500" aria-hidden="true">*</span></label>
                <select id="site" name="site" required class="field-input" @error('site') aria-invalid="true" aria-describedby="site-error" @enderror>
                    <option value="">Select a site…</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) old('site', $user->site) === (string) $site->id)>{{ $site->label() }}</option>
                    @endforeach
                </select>
                @error('site')<p id="site-error" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-600"><x-ui.icon name="warning" class="size-3.5" />{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    @include('admin.partials.account-signin')
</div>

@include('admin.partials.form-actions', [
    'cancel' => $editing ? route('admin.site-admins.show', $user) : route('admin.site-admins.index'),
    'createLabel' => 'Create Site Admin',
])
