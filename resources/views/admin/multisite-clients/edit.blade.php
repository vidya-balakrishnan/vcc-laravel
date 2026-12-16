<x-layouts.app :title="'Edit ' . $user->fullName()">
    <x-ui.page-header :title="'Edit ' . ($user->fullName() ?: $user->username)" description="Update details, site accounts and permissions."
        :back="['url' => route('admin.multisite-clients.show', $user), 'label' => 'Back to profile']" />
    @if ($access && ! $access->directoryAvailable)
        <x-ui.alert type="warning" class="mb-6">The site databases can't be reached right now, so account names and call types may be missing. Existing selections are kept.</x-ui.alert>
    @endif
    <form method="POST" action="{{ route('admin.multisite-clients.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.multisite-clients._form')
    </form>
</x-layouts.app>
