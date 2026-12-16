{{-- Delete button + confirmation dialog. Expects $user, $action; optional $id, $compact. --}}
@php($dialogId = $id ?? 'delete-' . $user->id)
@can('delete', $user)
    @if ($compact ?? false)
        <x-ui.button variant="danger-ghost" size="sm" icon="trash" class="hidden sm:inline-flex" data-dialog-open="{{ $dialogId }}" aria-label="Delete {{ $user->fullName() }}"><span class="hidden sm:inline">Delete</span></x-ui.button>
    @else
        <x-ui.button variant="danger" icon="trash" data-dialog-open="{{ $dialogId }}">Delete</x-ui.button>
    @endif
    <x-ui.confirm-dialog :id="$dialogId" title="Delete account?" :action="$action">
        <strong class="font-medium text-slate-900">{{ $user->fullName() }}</strong> ({{ $user->username }}) will lose access to the VCC Portal and reporting immediately. This cannot be undone.
    </x-ui.confirm-dialog>
@endcan
