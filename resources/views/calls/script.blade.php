<x-layouts.app title="Script fields">
    @include('calls.partials.detail-page', ['title' => 'Script fields of ' . $callId])
    <div class="card p-6">
        @fragment('details')
            @if ($fields === [])
                <p class="text-sm text-slate-500">No script fields were saved for this call.</p>
            @else
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[12rem_1fr]">
                    @foreach ($fields as $field)
                        <dt class="font-medium text-slate-500">{{ $field['field'] }}</dt>
                        <dd class="whitespace-pre-line break-words text-slate-900">{{ $field['value'] !== '' ? $field['value'] : '—' }}</dd>
                    @endforeach
                </dl>
            @endif
        @endfragment
    </div>
</x-layouts.app>
