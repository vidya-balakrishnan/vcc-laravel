{{-- Username + sign-in method + password section shared by every account form.
     Expects $user; optional $allowDirectory (default true). --}}
@php
    $editing = $user->exists;
    $allowDirectory ??= true;
    $usesDirectory = $allowDirectory && filter_var(old('LDAP', $user->LDAP === true), FILTER_VALIDATE_BOOLEAN);
@endphp
<section class="card" aria-labelledby="signin-heading">
    <div class="grid gap-6 p-6 md:grid-cols-3">
        <div>
            <h2 id="signin-heading" class="font-semibold text-slate-900">Sign-in</h2>
            <p class="mt-1 text-sm text-slate-500">
                @if ($allowDirectory)
                    Network accounts sign in with their Answernet (Active Directory) password.
                @else
                    Clients sign in with a password set here.
                @endif
            </p>
        </div>
        <div class="space-y-5 md:col-span-2">
            @if ($editing)
                <x-ui.field name="username" label="Username" :value="$user->username" readonly hint="Usernames can't be changed after the account is created." />
            @else
                <x-ui.field name="username" label="Username" :value="old('username')" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="50" required hint="Letters, numbers, dots, dashes, underscores and @. Must be unique." />
            @endif

            @if ($allowDirectory)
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
            @endif

            <div data-show-when-local @if ($usesDirectory) hidden @endif class="grid gap-5 sm:grid-cols-2">
                <x-ui.field name="password" type="password" :label="$editing ? 'New password' : 'Password'" autocomplete="new-password" :required="! $editing" :disabled="$usesDirectory"
                    :hint="$editing ? 'Leave blank to keep the current password.' : 'At least 8 characters.'" />
                <x-ui.field name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" :required="! $editing" :disabled="$usesDirectory" />
            </div>
            @if ($allowDirectory)
                <div data-show-when-directory @if (! $usesDirectory) hidden @endif>
                    <x-ui.alert type="info">No password is needed. The network password is checked at sign-in and kept in sync with reporting.</x-ui.alert>
                </div>
            @endif
        </div>
    </div>
</section>
