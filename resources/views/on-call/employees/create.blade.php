<x-layouts.app title="Add employee">
    <x-ui.page-header title="Add employee" :description="$did->account->label()" :back="['url' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id]), 'label' => 'On-Call']" />
    <form method="POST" action="{{ route('on-call.employees.store') }}" novalidate>
        @csrf
        <input type="hidden" name="did" value="{{ $did->id }}">
        @include('on-call.employees._form')
    </form>
</x-layouts.app>
