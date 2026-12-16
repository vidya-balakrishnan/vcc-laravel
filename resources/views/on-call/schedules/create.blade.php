<x-layouts.app title="Add schedule">
    <x-ui.page-header title="Add schedule" :description="'On-call list: ' . $list->title" :back="['url' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'label' => 'On-call lists']" />
    <form method="POST" action="{{ route('on-call.lists.schedules.store', $list->id) }}" novalidate>
        @csrf
        @include('on-call._read-only')
        @include('admin.partials.form-errors')
        <section class="card p-6">@include('on-call.schedules._fields')</section>
        @include('admin.partials.form-actions', ['cancel' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'editing' => false, 'createLabel' => 'Add schedule'])
    </form>
</x-layouts.app>
