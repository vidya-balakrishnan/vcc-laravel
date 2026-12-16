<x-layouts.app :title="'Edit ' . $user->fullName()">
    <x-ui.page-header :title="'Edit ' . ($user->fullName() ?: $user->username)" description="Update details, site and sign-in."
        :back="['url' => route('admin.site-admins.show', $user), 'label' => 'Back to profile']" />
    <form method="POST" action="{{ route('admin.site-admins.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.site-admins._form')
    </form>
</x-layouts.app>
