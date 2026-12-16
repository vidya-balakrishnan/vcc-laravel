<x-layouts.app :title="'Edit ' . $minder->name">
    <x-ui.page-header :title="'Edit ' . $minder->name" :back="['url' => route('minders.system.index'), 'label' => 'System minders']" />
    <form method="POST" action="{{ route('minders.system.update', $minder) }}" novalidate>
        @csrf
        @method('PUT')
        @include('minders.system._form')
    </form>
</x-layouts.app>
