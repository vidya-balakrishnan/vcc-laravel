<x-layouts.app title="Change password">
    <x-ui.page-header title="Change password" description="The password you use to sign in to the portal and to reports." />

    @if ($user->LDAP)
        <x-ui.alert type="info" class="max-w-2xl">
            You sign in with your Answernet network password, so it can't be changed here. Change your network password through IT; the portal picks it up the next time you sign in.
        </x-ui.alert>
    @else
        <form method="POST" action="{{ route('password.update') }}" class="max-w-2xl" novalidate>
            @csrf
            @method('PUT')
            @include('admin.partials.form-errors')
            <section class="card">
                <div class="space-y-5 p-6">
                    <x-ui.field name="username" label="Username" :value="$user->username" readonly autocomplete="username" />
                    <x-ui.field name="current_password" type="password" label="Current password" autocomplete="current-password" required autofocus />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field name="password" type="password" label="New password" autocomplete="new-password" required hint="At least 8 characters." />
                        <x-ui.field name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
                    <x-ui.button variant="secondary" :href="route('dashboard')">Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="key" loading="Saving…">Change password</x-ui.button>
                </div>
            </section>
        </form>
    @endif
</x-layouts.app>
