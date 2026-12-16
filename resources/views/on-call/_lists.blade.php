<div class="flex items-center justify-between gap-3 px-5 py-3">
    <p class="text-sm text-slate-500">Who operators call, and when</p>
    <x-ui.button size="sm" icon="plus" :href="route('on-call.lists.create', ['did' => $did->id])">Add list</x-ui.button>
</div>
@if ($lists === [])
    <p class="border-t border-slate-100 px-5 py-10 text-center text-sm text-slate-500">No on-call lists for this DID yet.</p>
@else
    <ul class="divide-y divide-slate-100 border-t border-slate-100">
        @foreach ($lists as $list)
            <li class="px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold text-slate-900">{{ $list->title ?: 'Untitled list' }}</h3>
                    <div class="flex items-center gap-1">
                        <x-ui.button variant="secondary" size="sm" icon="calendar" :href="route('on-call.lists.schedules.create', $list->id)">Add schedule</x-ui.button>
                        <x-ui.button variant="ghost" size="sm" icon="pencil" :href="route('on-call.lists.edit', $list->id)" aria-label="Rename {{ $list->title }}" />
                        <x-ui.button variant="danger-ghost" size="sm" icon="trash" data-dialog-open="delete-list-{{ $list->id }}" aria-label="Delete {{ $list->title }}" />
                        <x-ui.confirm-dialog :id="'delete-list-' . $list->id" title="Delete on-call list?" :action="route('on-call.lists.destroy', $list->id)">
                            “{{ $list->title }}” and its schedules will no longer be offered to operators.
                        </x-ui.confirm-dialog>
                    </div>
                </div>
                @if ($list->schedules === [])
                    <p class="mt-2 text-sm text-slate-500">No schedules yet.</p>
                @else
                    <ul class="mt-3 space-y-2">
                        @foreach ($list->schedules as $schedule)
                            <li class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <x-ui.icon name="clock" class="mt-0.5 size-4 text-slate-400" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-slate-900">{{ $schedule->description() }}</p>
                                    @php($people = array_values(array_filter(array_map(fn ($id) => $employeeNames[$id] ?? null, $schedule->employeeIds))))
                                    @if ($people === [])
                                        <p class="text-sm text-slate-500">No one on this schedule</p>
                                    @else
                                        <ol class="mt-1 flex flex-wrap gap-1.5 text-sm">
                                            @foreach ($people as $position => $name)
                                                <li class="inline-flex items-center gap-1 rounded-full bg-white px-2 py-0.5 text-slate-700 ring-1 ring-slate-200"><span class="text-xs tabular-nums text-slate-400">{{ $position + 1 }}</span>{{ $name }}</li>
                                            @endforeach
                                        </ol>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    <x-ui.button variant="ghost" size="sm" icon="pencil" :href="route('on-call.lists.schedules.edit', [$list->id, $schedule->id])" aria-label="Edit schedule {{ $schedule->description() }}" />
                                    <x-ui.button variant="danger-ghost" size="sm" icon="trash" data-dialog-open="delete-sched-{{ $schedule->id }}" aria-label="Delete schedule {{ $schedule->description() }}" />
                                    <x-ui.confirm-dialog :id="'delete-sched-' . $schedule->id" title="Delete schedule?" :action="route('on-call.lists.schedules.destroy', [$list->id, $schedule->id])">
                                        “{{ $schedule->description() }}” will be removed from {{ $list->title }}.
                                    </x-ui.confirm-dialog>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
@endif
