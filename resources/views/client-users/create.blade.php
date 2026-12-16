<x-layouts.app title="New Client User">
    <x-ui.page-header title="New Client User" :description="'A client login for accounts at ' . $site->label() . '.'"
        :back="['url' => route('client-users.index'), 'label' => 'Client Users']" />
    <form method="POST" action="{{ route('client-users.store') }}" novalidate>
        @csrf
        @include('client-users._form')
    </form>
</x-layouts.app>
