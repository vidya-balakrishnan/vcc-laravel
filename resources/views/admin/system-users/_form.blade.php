@php
    $editing = $user->exists;
    $granted = old('permissions', array_map(fn ($p) => $p->value, array_filter($permissions, fn ($p) => $user->hasPermission($p))));
    $editingSelf = $editing && auth()->user()->is($user);
@endphp

@include('admin.partials.form-errors')

<div class="space-y-6">
    @include('admin.partials.account-details')
    @include('admin.partials.account-signin')

    <section class="card" aria-labelledby="permissions-heading">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 id="permissions-heading" class="font-semibold text-slate-900">Permissions</h2>
                <p class="mt-1 text-sm text-slate-500">Choose which admin areas this account can manage.</p>
            </div>
            <fieldset class="md:col-span-2">
                <legend class="sr-only">Permissions</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->value }}" class="mt-0.5 size-4 rounded accent-brand-600" @checked(in_array($permission->value, $granted, true))>
                            <span>
                                <span class="block text-sm font-medium text-slate-900">{{ $permission->label() }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500">{{ $permission->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @if ($editingSelf)
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500"><x-ui.icon name="info" class="size-4" />You can't remove your own System Admins permission.</p>
                @endif
                @error('permissions')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                @error('permissions.*')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </fieldset>
        </div>
    </section>
</div>

@include('admin.partials.form-actions', [
    'cancel' => $editing ? route('admin.system-users.show', $user) : route('admin.system-users.index'),
    'createLabel' => 'Create System User',
])
