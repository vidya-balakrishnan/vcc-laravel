<x-layouts.app title="Add system minder">
    <x-ui.page-header title="Add system minder" :back="['url' => route('minders.system.index'), 'label' => 'System minders']" />
    <form method="POST" action="{{ route('minders.system.store') }}" novalidate>
        @csrf
        @include('minders.system._form')
    </form>
</x-layouts.app>
