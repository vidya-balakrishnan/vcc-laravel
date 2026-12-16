<x-layouts.app title="Edit schedule">
    <x-ui.page-header title="Edit schedule" :description="'On-call list: ' . $list->title" :back="['url' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'label' => 'On-call lists']" />
    <form method="POST" action="{{ route('on-call.lists.schedules.update', [$list->id, $schedule->id]) }}" novalidate>
        @csrf
        @method('PUT')
        @include('on-call._read-only')
        @include('admin.partials.form-errors')
        <section class="card p-6">@include('on-call.schedules._fields')</section>
        @include('admin.partials.form-actions', ['cancel' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'editing' => true])
    </form>
</x-layouts.app>
