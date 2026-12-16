<x-layouts.app :title="'Edit ' . $manual->name">
    <x-ui.page-header :title="'Edit ' . $manual->name" :back="['url' => route('admin.manuals.index'), 'label' => 'Manuals']" />
    <form method="POST" action="{{ route('admin.manuals.update', $manual) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.manuals._form')
    </form>
</x-layouts.app>
