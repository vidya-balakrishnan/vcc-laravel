<x-layouts.app title="New Site Admin">
    <x-ui.page-header title="New Site Admin" description="Create an administrator for one call-center site."
        :back="['url' => route('admin.site-admins.index'), 'label' => 'Site Admins']" />
    <form method="POST" action="{{ route('admin.site-admins.store') }}" novalidate>
        @csrf
        @include('admin.site-admins._form')
    </form>
</x-layouts.app>
