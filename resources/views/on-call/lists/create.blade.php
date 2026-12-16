<x-layouts.app title="Add on-call list">
    <x-ui.page-header title="Add on-call list" :description="$did->company . ' · ' . $did->formattedNumber()" :back="['url' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'label' => 'On-call lists']" />
    <form method="POST" action="{{ route('on-call.lists.store') }}" novalidate>
        @csrf
        <input type="hidden" name="did" value="{{ $did->id }}">
        @include('on-call._read-only')
        @include('admin.partials.form-errors')
        <section class="card divide-y divide-slate-200">
            <div class="grid gap-6 p-6 md:grid-cols-3">
                <div><h2 class="font-semibold text-slate-900">List</h2><p class="mt-1 text-sm text-slate-500">Operators pick a list by its title.</p></div>
                <x-ui.field name="title" label="Title" class="md:col-span-2" :value="old('title')" maxlength="255" required autofocus />
            </div>
            <div class="p-6">@include('on-call.schedules._fields', ['schedule' => null])</div>
        </section>
        @include('admin.partials.form-actions', ['cancel' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'editing' => false, 'createLabel' => 'Add list'])
    </form>
</x-layouts.app>
