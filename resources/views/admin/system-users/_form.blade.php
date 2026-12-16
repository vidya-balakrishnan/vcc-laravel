@php
    $editing = $user->exists;
    $usesDirectory = filter_var(old('LDAP', $user->LDAP === true), FILTER_VALIDATE_BOOLEAN);
    $granted = old('permissions', array_map(fn ($p) => $p->value, array_filter($permissions, fn ($p) => $user->hasPermission($p))));
    $editingSelf = $editing && auth()->user()->is($user);
@endphp

@if ($errors->any())
    <x-ui.alert type="error" class="mb-6">
        <p class="font-medium">Please fix the {{ $errors->count() === 1 ? 'highlighted field' : $errors->count() . ' highlighted fields' }}.</p>
    </x-ui.alert>
@endif

<div class="space-y-6">
    <section class="card" aria-labelledby="details-heading">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 id="details-heading" class="font-semibold text-slate-900">Personal details</h2>
                <p class="mt-1 text-sm text-slate-500">How this person appears across the portal.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 md:col-span-2">
                <x-ui.field name="fname" label="First name" :value="old('fname', $user->fname)" autocomplete="given-name" maxlength="50" required />
                <x-ui.field name="lname" label="Last name" :value="old('lname', $user->lname)" autocomplete="family-name" maxlength="50" required />
                <x-ui.field name="email" type="email" label="Email" :value="old('email', $user->email)" autocomplete="email" maxlength="100" required class="sm:col-span-2" />
            </div>
        </div>
    </section>

    <section class="card" aria-labelledby="signin-heading">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 id="signin-heading" class="font-semibold text-slate-900">Sign-in</h2>
                <p class="mt-1 text-sm text-slate-500">Network accounts sign in with their Answernet (Active Directory) password.</p>
            </div>
            <div class="space-y-5 md:col-span-2">
                @if ($editing)
                    <x-ui.field name="username" label="Username" :value="$user->username" readonly hint="Usernames can't be changed after the account is created." />
                @else
                    <x-ui.field name="username" label="Username" :value="old('username')" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="50" required hint="Letters, numbers, dots, dashes, underscores and @. Must be unique." />
                @endif

                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Sign-in method</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ([['0', 'Portal password', 'key', 'Signs in with a password set here.'], ['1', 'Network (LDAP)', 'directory', 'Signs in with their Answernet network password.']] as [$value, $label, $icon, $help])
                            <label class="relative flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 has-[:checked]:ring-1 has-[:checked]:ring-brand-500 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                                <input type="radio" name="LDAP" value="{{ $value }}" class="mt-0.5 size-4 accent-brand-600" @checked(($usesDirectory ? '1' : '0') === $value)>
                                <span>
                                    <span class="flex items-center gap-1.5 text-sm font-medium text-slate-900"><x-ui.icon :name="$icon" class="size-4 text-slate-500" />{{ $label }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $help }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('LDAP')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </fieldset>

                <div data-show-when-local @if ($usesDirectory) hidden @endif class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="password" type="password" :label="$editing ? 'New password' : 'Password'" autocomplete="new-password" :required="! $editing" :disabled="$usesDirectory"
                        :hint="$editing ? 'Leave blank to keep the current password.' : 'At least 8 characters.'" />
                    <x-ui.field name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" :required="! $editing" :disabled="$usesDirectory" />
                </div>
                <div data-show-when-directory @if (! $usesDirectory) hidden @endif>
                    <x-ui.alert type="info">No password is needed. The network password is checked at sign-in and kept in sync with reporting.</x-ui.alert>
                </div>
            </div>
        </div>
    </section>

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

<div class="sticky bottom-0 -mx-4 mt-6 flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50/90 px-4 py-4 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-10 lg:px-10">
    <x-ui.button variant="secondary" :href="$editing ? route('admin.system-users.show', $user) : route('admin.system-users.index')">Cancel</x-ui.button>
    <x-ui.button type="submit" icon="check" :loading="$editing ? 'Saving…' : 'Creating…'">{{ $editing ? 'Save changes' : 'Create System User' }}</x-ui.button>
</div>
