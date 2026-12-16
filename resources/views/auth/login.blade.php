<x-layouts.guest title="Sign in">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h1>
        <p class="mt-2 text-sm text-slate-500">Welcome back. Use your VCC Portal or Answernet network credentials.</p>
    </div>

    @if (session('status'))
        <x-ui.alert type="success" class="mt-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <x-ui.field name="username" label="Username" icon="id" :value="old('username')" autocomplete="username" required autofocus autocapitalize="none" spellcheck="false" />

        <x-ui.field name="password" type="password" label="Password" icon="lock" autocomplete="current-password" required />

        <div class="flex justify-end">
            @if (config('vcc.forgot_password_url'))
                <a href="{{ config('vcc.forgot_password_url') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">Forgot password?</a>
            @else
                <span class="text-sm text-slate-400" title="Password reset is not configured">Forgot password?</span>
            @endif
        </div>

        <x-ui.button type="submit" size="lg" class="w-full" loading="Signing in…">Sign in</x-ui.button>
    </form>

    <p class="mt-10 flex items-start gap-2 rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
        <x-ui.icon name="info" class="size-4 shrink-0 text-slate-400" />
        Accounts set up for network sign-in use your Answernet (Active Directory) password. Signed-in sessions end after {{ (int) (config('session.lifetime') / 60) }} hours of inactivity.
    </p>
</x-layouts.guest>
