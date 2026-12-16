@php
    use App\Domain\Calls\CallDuration;
    use App\Domain\Calls\CallTimeZones;
    $time = fn (DateTimeImmutable $t) => CallTimeZones::convert($t->format('Y-m-d H:i:s'), (string) $scope->site->tz, $timeZone)->format('M j, Y g:i:s A');
@endphp
<x-layouts.app title="Call segment log">
    @include('calls.partials.detail-page', ['title' => 'Segment log of ' . $callId])
    <div class="card overflow-hidden">
        @fragment('details')
            <div>
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Call segment log</h3>
                @if ($segments === [])
                    <p class="text-sm text-slate-500">No segments yet. The segment log may still be building.</p>
                @else
                    <div class="relative overflow-x-auto rounded-lg border border-slate-200 bg-white">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    @if ($scope->showAgents)<th scope="col" class="px-3 py-2">Agent</th>@endif
                                    <th scope="col" class="px-3 py-2">Unique ID</th>
                                    <th scope="col" class="px-3 py-2">Start</th>
                                    <th scope="col" class="px-3 py-2">End</th>
                                    <th scope="col" class="px-3 py-2 text-right">Duration</th>
                                    <th scope="col" class="px-3 py-2">Segment</th>
                                    <th scope="col" class="px-3 py-2"><span class="sr-only">Recording</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($segments as $segment)
                                    <tr>
                                        @if ($scope->showAgents)<td class="px-3 py-2">{{ $segment->agent ?: '—' }}</td>@endif
                                        <td class="px-3 py-2 font-mono text-xs">{{ $segment->relatedId }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ $time($segment->start) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ $time($segment->end) }}</td>
                                        <td class="px-3 py-2 text-right font-mono text-xs">{{ CallDuration::clock($segment->end->getTimestamp() - $segment->start->getTimestamp()) }}</td>
                                        <td class="px-3 py-2">{{ $segment->type }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">
                                            @if ($segment->recordingId && $scope->playRecordings)
                                                @php($url = route('calls.segment-recording', ['call' => $callId, 'segment' => $segment->recordingId]))
                                                <button type="button" class="icon-action" aria-label="Play {{ $segment->type }} recording" title="{{ $segment->type === 'Patch' ? 'The patch is part of the parent call recording; playback starts where the patch begins.' : 'Play recording' }}"
                                                    data-play="{{ $url }}{{ $segment->playFromSecond > 0 ? '#t=' . $segment->playFromSecond : '' }}" data-play-title="{{ $segment->relatedId }}" data-download="{{ $url }}?download=1"><x-ui.icon name="play" class="size-4" /></button>
                                                <a href="{{ $url }}?download=1" class="icon-action" aria-label="Download {{ $segment->type }} recording" title="Download recording"><x-ui.icon name="download" class="size-4" /></a>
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
