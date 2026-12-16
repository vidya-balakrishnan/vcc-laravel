<x-layouts.app :title="'Edit ' . $user->fullName()">
    <x-ui.page-header :title="'Edit ' . ($user->fullName() ?: $user->username)" description="Update details, sign-in method and permissions."
        :back="['url' => route('admin.system-users.show', $user), 'label' => 'Back to profile']" />

    <form method="POST" action="{{ route('admin.system-users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.system-users._form')
    </form>
</x-layouts.app>
