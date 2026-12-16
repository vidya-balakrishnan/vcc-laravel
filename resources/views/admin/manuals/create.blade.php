<x-layouts.app title="Add manual">
    <x-ui.page-header title="Add manual" :back="['url' => route('admin.manuals.index'), 'label' => 'Manuals']" />
    <form method="POST" action="{{ route('admin.manuals.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.manuals._form')
    </form>
</x-layouts.app>
