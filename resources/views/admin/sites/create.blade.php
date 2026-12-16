<x-layouts.app title="New Site">
    <x-ui.page-header title="New Site" description="Add a call-center site. System Admins get reporting access to it automatically."
        :back="['url' => route('admin.sites.index'), 'label' => 'Sites']" />
    <form method="POST" action="{{ route('admin.sites.store') }}" novalidate>
        @csrf
        @include('admin.sites._form')
    </form>
</x-layouts.app>
