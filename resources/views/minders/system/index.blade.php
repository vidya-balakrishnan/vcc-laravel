<x-layouts.app title="System minders">
    <x-ui.page-header title="System minders" :description="'Scheduled announcements for ' . $site->label() . ' · times in ' . \App\Domain\Calls\CallTimeZones::label((string) $site->tz ?: $zone->getName())" :back="['url' => route('minders.index'), 'label' => 'Minders']">
        <x-slot:actions>
            <x-ui.button :href="route('minders.system.create')" icon="plus">Add minder</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @include('minders._read-only')

    <div class="card overflow-hidden">
        @if ($minders->isEmpty())
            @include('admin.partials.empty-state', ['icon' => 'clock', 'title' => 'No system minders', 'hint' => 'Add a scheduled announcement for this site.', 'filtered' => false, 'clear' => ''])
        @else
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-6">Name</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">Frequency</th>
                            <th scope="col" class="px-4 py-3">Next run</th>
                            <th scope="col" class="px-4 py-3 sm:pr-6"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($minders as $minder)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium text-slate-900 sm:pl-6"><a href="{{ route('minders.system.edit', $minder) }}" class="hover:text-brand-700">{{ $minder->name }}</a></td>
                                <td class="max-w-72 px-4 py-3 text-slate-600 [overflow-wrap:anywhere]">{{ str_replace(',', ', ', (string) $minder->email) }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $minder->frequency()?->label() ?? '—' }}
                                    @if ($minder->frequency()?->usesDays())
                                        <span class="block text-xs text-slate-400">{{ collect($minder->days())->map(fn ($d) => ucfirst($d))->implode(' ') }}@if ($minder->frequency() === \App\Domain\Minders\MinderFrequency::Hourly) · {{ $minder->repeatHours }}h @endif</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($minder->active)
                                        <span class="text-slate-900">{{ $minder->nextDate?->setTimezone($zone)->format('M j, Y g:i A') ?? '—' }}</span>
                                    @else
                                        <x-ui.badge>Disabled</x-ui.badge>
                                    @endif
                                </td>
                                <td class="w-px whitespace-nowrap px-4 py-3 sm:pr-6">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button variant="ghost" size="sm" icon="pencil" :href="route('minders.system.edit', $minder)" aria-label="Edit {{ $minder->name }}"><span class="hidden sm:inline">Edit</span></x-ui.button>
                                        <x-ui.button variant="danger-ghost" size="sm" icon="trash" data-dialog-open="delete-minder-{{ $minder->id }}" aria-label="Delete {{ $minder->name }}" />
                                        <x-ui.confirm-dialog :id="'delete-minder-' . $minder->id" title="Delete minder?" :action="route('minders.system.destroy', $minder)">
                                            “{{ $minder->name }}” will stop sending. This cannot be undone.
                                        </x-ui.confirm-dialog>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
