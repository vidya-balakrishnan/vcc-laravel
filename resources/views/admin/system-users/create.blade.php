<x-layouts.app title="New System User">
    <x-ui.page-header title="New System User" description="Create a System Admin account. Reporting access is set up automatically."
        :back="['url' => route('admin.system-users.index'), 'label' => 'System Users']" />

    <form method="POST" action="{{ route('admin.system-users.store') }}" novalidate>
        @csrf
        @include('admin.system-users._form')
    </form>
</x-layouts.app>
