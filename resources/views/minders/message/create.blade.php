<x-layouts.app title="Add message minder">
    <x-ui.page-header title="Add message minder" :back="['url' => route('minders.message.index', ['account' => $did->account->id, 'did' => $did->id]), 'label' => 'Message minders']" />
    <form method="POST" action="{{ route('minders.message.store') }}" novalidate>
        @csrf
        @include('minders.message._form')
    </form>
</x-layouts.app>
