@php
    use App\Domain\Calls\CallTimeZones;
    $stamp = fn (?\Carbon\CarbonImmutable $t) => $t === null ? null : CallTimeZones::convert($t->format('Y-m-d H:i:s'), 'UTC', $timeZone)->format('M j, Y g:i A');
@endphp
<x-layouts.app title="Comment">
    @include('calls.partials.detail-page', ['title' => 'Comment on ' . $callId])
    <div class="card p-6">
        @fragment('details')
            <form method="POST" action="{{ route('calls.comment.update', $callId) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <p class="text-sm text-slate-500">Call <span class="font-mono text-slate-700">{{ $callId }}</span>. Everyone who can see this call can read the comment.</p>
                <div>
                    <label for="comment" class="mb-1.5 block text-sm font-medium text-slate-700">Comment</label>
                    <textarea id="comment" name="comment" rows="5" maxlength="5000" class="field-input" autofocus>{{ old('comment', $comment?->comment) }}</textarea>
                    @if ($comment && $comment->comment !== '')
                        <p class="mt-1.5 text-xs text-slate-500">Last updated by {{ $author }} on {{ $stamp($comment->updated_at) }}.</p>
                    @endif
                    <p class="mt-1 text-xs text-slate-500">Leave it empty to clear the comment.</p>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" type="button" data-dialog-close>Cancel</x-ui.button>
                    <x-ui.button type="submit" icon="check">Save comment</x-ui.button>
                </div>
            </form>
        @endfragment
    </div>
</x-layouts.app>
