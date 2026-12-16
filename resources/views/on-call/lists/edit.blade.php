<x-layouts.app title="Rename on-call list">
    <x-ui.page-header :title="$list->title ?: 'Untitled list'" :description="$did->company . ' · ' . $did->formattedNumber()" :back="['url' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'label' => 'On-call lists']" />
    <form method="POST" action="{{ route('on-call.lists.update', $list->id) }}" novalidate>
        @csrf
        @method('PUT')
        @include('on-call._read-only')
        @include('admin.partials.form-errors')
        <section class="card grid gap-6 p-6 md:grid-cols-3">
            <div><h2 class="font-semibold text-slate-900">List</h2><p class="mt-1 text-sm text-slate-500">Schedules are changed from the on-call lists page.</p></div>
            <x-ui.field name="title" label="Title" class="md:col-span-2" :value="old('title', $list->title)" maxlength="255" required autofocus />
        </section>
        @include('admin.partials.form-actions', ['cancel' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id, 'tab' => 'lists']), 'editing' => true])
    </form>
</x-layouts.app>
