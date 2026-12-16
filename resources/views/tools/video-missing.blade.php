<x-layouts.app title="Video not available">
    <x-ui.page-header :title="$video->title()" :back="['url' => route('tools.videos'), 'label' => 'Training videos']" />
    @include('calls.unavailable', ['message' => 'This video is not available on this server yet. Please contact support.'])
</x-layouts.app>
