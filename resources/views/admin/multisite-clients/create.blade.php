<x-layouts.app title="New Multisite Client">
    <x-ui.page-header title="New Multisite Client" description="A client login that sees accounts at several sites."
        :back="['url' => route('admin.multisite-clients.index'), 'label' => 'Multisite Clients']" />
    <form method="POST" action="{{ route('admin.multisite-clients.store') }}" novalidate>
        @csrf
        @include('admin.multisite-clients._form')
    </form>
</x-layouts.app>
