@php
    use App\Domain\Calls\CallDuration;
    use App\Domain\Calls\CallTimeZones;
    $time = fn (DateTimeImmutable $t) => CallTimeZones::convert($t->format('Y-m-d H:i:s'), (string) $scope->site->tz, $timeZone)->format('M j, Y g:i:s A');
@endphp
<x-layouts.app title="Transferred calls">
    @include('calls.partials.detail-page', ['title' => 'Transferred calls of ' . $callId])
    <div class="card overflow-hidden">
        @fragment('details')
            <div>
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Transferred calls</h3>
                @if ($children === [])
                    <p class="text-sm text-slate-500">No transferred calls yet. The transfer may still be in progress.</p>
                @else
                    <div class="relative overflow-x-auto rounded-lg border border-slate-200 bg-white">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    @if ($scope->showAgents)<th scope="col" class="px-3 py-2">Agent</th>@endif
                                    <th scope="col" class="px-3 py-2">Unique ID</th>
                                    <th scope="col" class="px-3 py-2">DOD</th>
                                    <th scope="col" class="px-3 py-2">Start</th>
                                    <th scope="col" class="px-3 py-2">End</th>
                                    <th scope="col" class="px-3 py-2 text-right">Duration</th>
                                    <th scope="col" class="px-3 py-2"><span class="sr-only">Recording</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($children as $child)
                                    <tr>
                                        @if ($scope->showAgents)<td class="px-3 py-2">{{ $child->agent ?: '—' }}</td>@endif
                                        <td class="px-3 py-2 font-mono text-xs">{{ $child->callId }}</td>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $child->dod ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ $time($child->start) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ $time($child->end) }}</td>
                                        <td class="px-3 py-2 text-right font-mono text-xs">{{ CallDuration::clock($child->end->getTimestamp() - $child->start->getTimestamp()) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">
                                            @if ($child->hasRecording && $scope->playRecordings)
                                                <button type="button" class="icon-action" aria-label="Play recording of {{ $child->callId }}" title="Play recording"
                                                    data-play="{{ route('calls.recording', $child->callId) }}" data-play-title="{{ $child->callId }}" data-download="{{ route('calls.recording', ['call' => $child->callId, 'download' => 1]) }}"><x-ui.icon name="play" class="size-4" /></button>
                                                <a href="{{ route('calls.recording', ['call' => $child->callId, 'download' => 1]) }}" class="icon-action" aria-label="Download recording of {{ $child->callId }}" title="Download recording"><x-ui.icon name="download" class="size-4" /></a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endfragment
    </div>
</x-layouts.app>
