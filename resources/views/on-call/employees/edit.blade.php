<x-layouts.app :title="$employee->name">
    <x-ui.page-header :title="$employee->name" :description="$did->account->label()" :back="['url' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id]), 'label' => 'On-Call']" />
    <form method="POST" action="{{ route('on-call.employees.update', $employee->id) }}" novalidate>
        @csrf
        @method('PUT')
        @include('on-call.employees._form')
    </form>
</x-layouts.app>
