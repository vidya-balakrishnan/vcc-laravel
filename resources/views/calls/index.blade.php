@php
    use App\Domain\Calls\CallDuration;
    use App\Domain\Calls\CallTimeZones;

    $tz = $calls?->timeZone ?? (string) $scope->site->tz;
    $query = $filters->query();
    $time = fn (DateTimeImmutable $t) => $t->format('M j, Y g:i A');
    $sameDay = fn (DateTimeImmutable $start, DateTimeImmutable $end) => $start->format('Y-m-d') === $end->format('Y-m-d');
    $columns = 8 + ($scope->isAdmin() ? 1 : 0) + ($scope->showAgents ? 1 : 0);
    $showAccountFilter = $scope->isAdmin() || count($accounts) > 1;
@endphp
<x-layouts.app title="Calls">
    <x-ui.page-header title="Calls" :description="$scope->site->label() . ' · times shown in ' . CallTimeZones::label($tz)" />

    {{-- Filters --}}
    <form method="GET" action="{{ route('calls.index') }}" class="card mb-6 p-4 sm:p-5" role="search" aria-label="Filter calls">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-12">
            <div class="xl:col-span-4">
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Search</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-ui.icon name="search" class="size-4.5" /></span>
                    <input id="search" name="search" type="search" value="{{ $filters->search }}" maxlength="100" class="field-input pl-10" placeholder="Unique ID, agent, number or a date" aria-describedby="search-hint">
                </div>
                <p id="search-hint" class="mt-1 text-xs text-slate-500">A date like 12/01/2026 or 12/01/2026 2:00 PM finds calls in that day, hour or minute.</p>
            </div>
            <div class="xl:col-span-2">
                <label for="from" class="mb-1.5 block text-sm font-medium text-slate-700">From</label>
                <input id="from" name="from" type="datetime-local" value="{{ $filters->from }}" class="field-input" @error('from') aria-invalid="true" @enderror>
                @error('from')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="xl:col-span-2">
                <label for="to" class="mb-1.5 block text-sm font-medium text-slate-700">To <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="to" name="to" type="datetime-local" value="{{ $filters->to }}" class="field-input" @error('to') aria-invalid="true" @enderror>
                @error('to')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            @if ($showAccountFilter)
                <div class="xl:col-span-4">
                    <label for="account" class="mb-1.5 block text-sm font-medium text-slate-700">Account</label>
                    <select id="account" name="account" class="field-input">
                        <option value="">{{ $scope->isAdmin() ? 'All accounts' : 'All my accounts' }}</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->number }}" @selected($filters->account === $account->number)>{{ $account->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="xl:col-span-4">
                <label for="tz" class="mb-1.5 block text-sm font-medium text-slate-700">Time zone</label>
                <select id="tz" name="tz" class="field-input">
                    @foreach ($calls?->timeZones ?? [$tz] as $zone)
                        <option value="{{ $zone }}" @selected(CallTimeZones::same($zone, $tz) && strcasecmp($zone, $tz) === 0)>{{ CallTimeZones::label($zone) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="xl:col-span-2">
                <label for="per_page" class="mb-1.5 block text-sm font-medium text-slate-700">Per page</label>
                <select id="per_page" name="per_page" class="field-input">
                    @foreach (\App\Application\DTOs\Calls\CallFilters::PAGE_SIZES as $size)
                        <option value="{{ $size }}" @selected($filters->perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2 md:col-span-2 xl:col-span-6 xl:justify-end">
                @if ($filters->isFiltered())
                    <x-ui.button variant="secondary" :href="route('calls.index', array_filter(['tz' => $filters->timeZone, 'per_page' => $filters->perPage]))">Clear</x-ui.button>
                @endif
                <x-ui.button type="submit" icon="search">Search</x-ui.button>
            </div>
        </div>
        @if (! $filters->isFiltered() && (string) $filters->search === '')
            <p class="mt-4 flex items-center gap-1.5 text-xs text-slate-500"><x-ui.icon name="info" class="size-4" />Showing the last {{ config('vcc.calls.recent_days') }} days. Search or pick dates to look further back.</p>
        @endif
    </form>

    @if ($error)
        <x-ui.alert type="error" class="mb-6">{{ $error }}</x-ui.alert>
    @endif

    @if ($calls)
        <div class="card min-w-0 overflow-hidden">
            <div class="flex flex-col gap-2 border-b border-slate-200 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-slate-600">
                    @if ($calls->total > 0)
                        <span class="font-medium text-slate-900">{{ number_format($calls->firstItem()) }}–{{ number_format($calls->lastItem()) }}</span> of
                    @endif
                    <span class="font-medium text-slate-900">{{ number_format($calls->total) }}</span> {{ str('call')->plural($calls->total) }}
                </p>
                @include('calls.partials.pager', ['calls' => $calls, 'query' => $query])
            </div>

            @if ($calls->calls === [])
                <div class="flex flex-col items-center px-6 py-16 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-ui.icon name="phone" class="size-6" /></span>
                    <h2 class="mt-4 font-semibold text-slate-900">No calls found</h2>
                    <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $filters->isFiltered() ? 'Nothing matches these filters. Try a wider date range or a different search.' : 'There are no calls in the last ' . config('vcc.calls.recent_days') . ' days.' }}</p>
                </div>
            @else
                {{-- relative: keeps screen-reader-only text inside the scroll box instead of widening the page --}}
                <div class="relative overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm" data-calls-table>
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                @if ($scope->isAdmin())<th scope="col" class="px-2 py-3 2xl:px-3 sm:pl-5">Account</th>@endif
                                @if ($scope->showAgents)<th scope="col" class="w-28 px-2 py-3 2xl:px-3 {{ $scope->isAdmin() ? '' : 'sm:pl-5' }}">Agent</th>@endif
                                <th scope="col" class="px-2 py-3 2xl:px-3 {{ $scope->isAdmin() || $scope->showAgents ? '' : 'sm:pl-5' }}">Unique ID</th>
                                <th scope="col" class="px-2 py-3 2xl:px-3">Caller ID</th>
                                <th scope="col" class="px-2 py-3 2xl:px-3">DID/DOD</th>
                                <th scope="col" class="px-2 py-3 2xl:px-3">Time</th>
                                <th scope="col" class="px-2 py-3 2xl:px-3 text-right">Duration</th>
                                <th scope="col" class="px-2 py-3 2xl:px-3 text-right" title="Length of the recording; it may differ from the call duration"><span class="tracking-normal">Recording<br>Duration</span></th>
                                <th scope="col" class="px-2 py-3 2xl:px-3">Type</th>
                                <th scope="col" class="px-2 py-3 2xl:px-3 text-right sm:pr-5"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($calls->calls as $call)
                                @php($rowId = 'call-' . $loop->index)
                                <tr class="transition hover:bg-slate-50/70">
                                    @if ($scope->isAdmin())
                                        <td class="w-[8.5rem] max-w-[8.5rem] px-2 py-3 2xl:px-3 sm:pl-5">
                                            <span class="line-clamp-2 min-w-[7rem] font-medium text-slate-900" title="{{ $call->accountName }}">{{ $call->accountName ?: '—' }}</span>
                                            <span class="block font-mono text-xs text-slate-500">{{ $call->accountNumber }}</span>
                                        </td>
                                    @endif
                                    @if ($scope->showAgents)<td class="w-28 max-w-28 px-2 py-3 2xl:px-3 text-slate-700 {{ $scope->isAdmin() ? '' : 'sm:pl-5' }}"><span class="line-clamp-2 min-w-[5.5rem] [overflow-wrap:anywhere]" title="{{ $call->agent }}">{{ $call->agent ?: '—' }}</span></td>@endif
                                    <td class="px-2 py-3 2xl:px-3 font-mono text-xs text-slate-700 {{ $scope->isAdmin() || $scope->showAgents ? '' : 'sm:pl-5' }}">{!! str_replace('.', '.<wbr>', e($call->displayId)) !!}</td>
                                    <td class="whitespace-nowrap px-2 py-3 2xl:px-3 font-mono text-xs text-slate-700">{{ $call->callerId ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-2 py-3 2xl:px-3 font-mono text-xs text-slate-700">{{ $call->did ?: '—' }}</td>
                                    <td class="px-2 py-3 2xl:px-3">
                                        <span class="block text-slate-900 2xl:whitespace-nowrap"><span class="whitespace-nowrap">{{ $call->start->format('M j, Y') }}</span> <span class="whitespace-nowrap">{{ $call->start->format('g:i:s A') }}</span></span>
                                        <span class="block text-xs text-slate-500 2xl:whitespace-nowrap">Ended @unless ($sameDay($call->start, $call->end))<span class="whitespace-nowrap">{{ $call->end->format('M j, Y') }}</span> @endunless<span class="whitespace-nowrap">{{ $call->end->format('g:i:s A') }}</span></span>
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3 2xl:px-3 text-right font-mono text-xs text-slate-900">{{ CallDuration::clock($call->durationSeconds()) }}</td>
                                    <td class="whitespace-nowrap px-2 py-3 2xl:px-3 text-right font-mono text-xs text-slate-500">{{ $call->talkTime ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-2 py-3 2xl:px-3">
                                        <x-ui.badge :color="$call->kind->color()">{{ $call->kind->label() }}</x-ui.badge>
                                    </td>
                                    <td class="min-w-[6.5rem] px-2 py-3 2xl:px-3 sm:pr-5">
                                        <div class="ml-auto flex max-w-[6.5rem] flex-wrap items-center justify-end">
                                            @if ($call->hasChildren && $call->callId)
                                                <button type="button" class="icon-action" title="Show transferred calls" aria-label="Show transferred calls of {{ $call->displayId }}" aria-expanded="false" aria-controls="{{ $rowId }}-details"
                                                    data-detail-toggle="{{ $rowId }}-details" data-url="{{ route('calls.children', ['call' => $call->callId, 'tz' => $calls->timeZone]) }}"><x-ui.icon name="transfer" class="size-4.5" /></button>
                                            @endif
                                            @if ($call->hasSegments && $scope->viewSegments && $call->callId)
                                                <button type="button" class="icon-action" title="Show call segment log" aria-label="Show segment log of {{ $call->displayId }}" aria-expanded="false" aria-controls="{{ $rowId }}-details"
                                                    data-detail-toggle="{{ $rowId }}-details" data-url="{{ route('calls.segments', ['call' => $call->callId, 'tz' => $calls->timeZone]) }}"><x-ui.icon name="list" class="size-4.5" /></button>
                                            @endif
                                            @if ($call->callId && isset($calls->scripted[$call->callId]))
                                                <a href="{{ route('calls.script', $call->callId) }}" class="icon-action" title="View script fields" aria-label="View script fields of {{ $call->displayId }}"
                                                    data-dialog-load="call-dialog" data-dialog-title="Script fields"><x-ui.icon name="table" class="size-4.5" /></a>
                                            @endif
                                            @if ($call->messageId)
                                                <a href="{{ route('calls.message', ['message' => $call->messageId, 'tz' => $calls->timeZone]) }}" class="icon-action" title="View message" aria-label="View message of {{ $call->displayId }}"
                                                    data-dialog-load="call-dialog" data-dialog-title="Message"><x-ui.icon name="mail" class="size-4.5" /></a>
                                            @endif
                                            @if ($call->hasRecording && $scope->playRecordings && $call->callId)
                                                <button type="button" class="icon-action" title="Play recording (its length may differ from the call duration)" aria-label="Play recording of {{ $call->displayId }}"
                                                    data-play="{{ route('calls.recording', $call->callId) }}" data-play-title="{{ $call->displayId }}" data-download="{{ route('calls.recording', ['call' => $call->callId, 'download' => 1]) }}"><x-ui.icon name="play" class="size-4.5" /></button>
                                                <a href="{{ route('calls.recording', ['call' => $call->callId, 'download' => 1]) }}" class="icon-action" title="Download recording" aria-label="Download recording of {{ $call->displayId }}"><x-ui.icon name="download" class="size-4.5" /></a>
                                            @endif
                                            @if ($call->callId)
                                                @php($commented = isset($calls->commented[$call->callId]))
                                                <a href="{{ route('calls.comment.edit', ['call' => $call->callId, 'tz' => $calls->timeZone]) }}" @class(['icon-action', 'text-brand-600' => $commented])
                                                    title="{{ $commented ? 'Edit comment' : 'Add comment' }}" aria-label="{{ $commented ? 'Edit comment' : 'Add comment' }} on {{ $call->displayId }}"
                                                    data-dialog-load="call-dialog" data-dialog-title="Comment"><x-ui.icon name="chat" class="size-4.5" /></a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @if (($call->hasChildren || $call->hasSegments) && $call->callId)
                                    <tr id="{{ $rowId }}-details" hidden class="bg-slate-50/60">
                                        <td colspan="{{ $columns }}" class="px-4 py-4 sm:px-6" data-detail-body aria-live="polite"></td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end border-t border-slate-200 px-4 py-3 sm:px-6">
                    @include('calls.partials.pager', ['calls' => $calls, 'query' => $query])
                </div>
            @endif
        </div>
    @endif

    {{-- Shared dialog for messages and comments --}}
    <dialog id="call-dialog" aria-labelledby="call-dialog-title" class="m-auto w-full max-w-2xl rounded-2xl bg-white p-0 text-left shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h2 id="call-dialog-title" class="font-semibold text-slate-900" data-dialog-heading>Details</h2>
            <button type="button" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-dialog-close aria-label="Close"><x-ui.icon name="x" /></button>
        </div>
        <div class="max-h-[70vh] overflow-y-auto px-6 py-5" data-dialog-body aria-live="polite"></div>
    </dialog>

    {{-- Recording player --}}
    <dialog id="player-dialog" aria-labelledby="player-title" class="m-auto w-full max-w-lg rounded-2xl bg-white p-0 text-left shadow-2xl" data-player>
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h2 id="player-title" class="font-semibold text-slate-900">Recording <span class="font-mono text-sm font-normal text-slate-500" data-player-title></span></h2>
            <button type="button" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-dialog-close aria-label="Close"><x-ui.icon name="x" /></button>
        </div>
        <div class="space-y-4 px-6 py-5">
            <audio controls preload="none" class="w-full" data-player-audio></audio>
            <p class="hidden text-sm text-rose-600" data-player-error role="alert">This recording could not be played. It may not be on the recording server yet.</p>
            <div class="flex items-center justify-between text-xs text-slate-500">
                <span>The recording's length may differ from the call duration.</span>
                <a href="#" class="font-medium text-brand-700 hover:underline" data-player-download>Download</a>
            </div>
        </div>
    </dialog>
</x-layouts.app>
