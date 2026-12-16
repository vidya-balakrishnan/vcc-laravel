@php
    use App\Domain\Calls\CallTimeZones;
    // Times are stored in the site zone; one OpenAnswer account is stored in Central time (.NET ViewMessage).
    $eastern = CallTimeZones::same($siteZone, $timeZone) && $message->accountId === config('vcc.calls.eastern_account_id');
    $show = function (?DateTimeImmutable $t, string $format) use ($siteZone, $timeZone, $eastern): string {
        if ($t === null) {
            return '—';
        }

        [$from, $to] = $eastern ? ['America/Chicago', 'America/New_York'] : [$siteZone, $timeZone];

        return CallTimeZones::convert($t->format('Y-m-d H:i:s'), $from, $to)->format($format);
    };
@endphp
<x-layouts.app title="Message">
    @include('calls.partials.detail-page', ['title' => 'Message'])
    <div class="card p-6">
        @fragment('details')
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-[10rem_1fr]">
                <dt class="font-medium text-slate-500">Taken at</dt>
                <dd class="text-slate-900">{{ $show($message->takenAt, 'M j, Y g:i A') }}</dd>
                <dt class="font-medium text-slate-500">For</dt>
                <dd class="text-slate-900">{{ $message->callType ?: '—' }}</dd>
                <dt class="font-medium text-slate-500">Delivered to</dt>
                <dd class="text-slate-900">
                    @forelse ($message->deliveries as $delivery)
                        <span class="block">{{ $show($delivery['time'], 'M j, Y g:i A') }} — {{ $delivery['name'] }}@if ($delivery['contact'] !== '') <span class="text-slate-500">({{ $delivery['contact'] }})</span>@endif</span>
                    @empty
                        <span class="text-slate-500">Not delivered yet</span>
                    @endforelse
                </dd>
                @foreach ($message->fields as $field)
                    <dt class="font-medium text-slate-500">{{ $field['caption'] }}</dt>
                    <dd class="whitespace-pre-line break-words text-slate-900">{{ $field['value'] }}</dd>
                @endforeach
            </dl>
        @endfragment
    </div>
</x-layouts.app>
