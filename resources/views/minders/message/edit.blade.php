<x-layouts.app title="Edit message minder">
    <x-ui.page-header title="Edit message minder" :back="['url' => route('minders.message.index', ['account' => $did->account->id, 'did' => $did->id]), 'label' => 'Message minders']" />
    <form method="POST" action="{{ route('minders.message.update', $minder->id) }}" novalidate>
        @csrf
        @method('PUT')
        @include('minders.message._form')
    </form>
</x-layouts.app>
