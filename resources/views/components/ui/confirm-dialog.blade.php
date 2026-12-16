{{-- Accessible confirmation built on <dialog>. Open with data-dialog-open="{{ $id }}". --}}
@props(['id', 'title', 'action', 'method' => 'DELETE', 'confirm' => 'Delete'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="m-auto w-full max-w-md rounded-2xl bg-white p-0 text-left shadow-2xl">
    <form method="POST" action="{{ $action }}" class="p-6">
        @csrf
        @method($method)
        <div class="flex gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600"><x-ui.icon name="warning" class="size-6" /></span>
            <div>
                <h2 id="{{ $id }}-title" class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                <div class="mt-2 text-sm text-slate-600">{{ $slot }}</div>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button variant="secondary" data-dialog-close autofocus>Cancel</x-ui.button>
            <x-ui.button variant="danger" type="submit" icon="trash" loading="Deleting…">{{ $confirm }}</x-ui.button>
        </div>
    </form>
</dialog>
