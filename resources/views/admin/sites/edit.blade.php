<x-layouts.app :title="'Edit ' . $site->label()">
    <x-ui.page-header :title="'Edit ' . $site->label()" description="Update the site and its database connections."
        :back="['url' => route('admin.sites.show', $site), 'label' => 'Back to site']" />
    <form method="POST" action="{{ route('admin.sites.update', $site) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.sites._form')
    </form>
</x-layouts.app>
