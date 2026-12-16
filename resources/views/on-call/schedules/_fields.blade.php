@php
    use App\Domain\OnCall\ScheduleType;
    use App\Domain\OnCall\Weekday;

    $type = old('type', $schedule?->type->value ?? ScheduleType::Always->value);
    $chosenDays = array_map('intval', (array) old('days', array_map(fn ($d) => $d->value, $schedule?->days ?? [])));
    $from = old('from_time', match ($schedule?->type) {
        ScheduleType::Days => $schedule->startTime,
        ScheduleType::DateRange => $schedule->startDate ? substr($schedule->startDate, 11) : null,
        ScheduleType::DayRange => $schedule->dayRange?->startTime,
        default => null,
    } ?? '08:00');
    $to = old('to_time', match ($schedule?->type) {
        ScheduleType::Days => $schedule->endTime,
        ScheduleType::DateRange => $schedule->endDate ? substr($schedule->endDate, 11) : null,
        ScheduleType::DayRange => $schedule->dayRange?->endTime,
        default => null,
    } ?? '17:00');
    $times = [];
    for ($minutes = 0; $minutes < 1440; $minutes += 5) {
        $times[sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60)] = sprintf('%d:%02d %s', (intdiv($minutes, 60) % 12) ?: 12, $minutes % 60, $minutes < 720 ? 'AM' : 'PM');
    }
    $chosen = array_map('intval', (array) old('employees', $schedule?->employeeIds ?? []));
    $ordered = [
        ...array_values(array_filter(array_map(fn ($id) => collect($employees)->firstWhere('id', $id), $chosen))),
        ...array_values(array_filter($employees, fn ($e) => ! in_array($e->id, $chosen, true))),
    ];
    $timeSelect = function (string $name, string $label, ?string $value) use ($times) {
        return view('on-call.schedules._time', compact('name', 'label', 'value', 'times'));
    };
@endphp
<div class="grid gap-6 md:grid-cols-3" data-schedule>
    <div>
        <h2 class="font-semibold text-slate-900">Schedule</h2>
        <p class="mt-1 text-sm text-slate-500">When this list applies and who operators call, in order.</p>
    </div>
    <div class="space-y-6 md:col-span-2">
        <fieldset>
            <legend class="mb-2 text-sm font-medium text-slate-700">Applies</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (ScheduleType::cases() as $option)
                    <label class="flex cursor-pointer items-start gap-2 rounded-xl border border-slate-200 p-3 text-sm has-checked:border-brand-500 has-checked:bg-brand-50/60">
                        <input type="radio" name="type" value="{{ $option->value }}" class="mt-0.5 border-slate-300 text-brand-600" @checked($type === $option->value) data-schedule-type>
                        <span class="text-slate-800">{{ $option->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('type')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </fieldset>

        <fieldset data-schedule-for="2">
            <legend class="mb-2 text-sm font-medium text-slate-700">Days</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (Weekday::cases() as $day)
                    <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-sm has-checked:border-brand-500 has-checked:bg-brand-50/60">
                        <input type="checkbox" name="days[]" value="{{ $day->value }}" class="rounded border-slate-300 text-brand-600" @checked(in_array($day->value, $chosenDays, true))> {{ $day->short() }}
                    </label>
                @endforeach
            </div>
            @error('days')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2" data-schedule-for="2 3 4">
            <div class="space-y-3">
                <div data-schedule-for="3"><x-ui.field name="start_date" type="date" label="Start date" :value="old('start_date', $schedule?->startDate ? substr($schedule->startDate, 0, 10) : null)" /></div>
                <div data-schedule-for="4">
                    <label for="start_day" class="mb-1.5 block text-sm font-medium text-slate-700">Start day</label>
                    <select id="start_day" name="start_day" class="field-input" @error('start_day') aria-invalid="true" @enderror>
                        <option value="">Choose a day…</option>
                        @foreach (Weekday::cases() as $day)
                            <option value="{{ $day->value }}" @selected((int) old('start_day', $schedule?->dayRange?->startDay->value) === $day->value)>{{ $day->name }}</option>
                        @endforeach
                    </select>
                    @error('start_day')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                {{ $timeSelect('from_time', 'Start time', $from) }}
            </div>
            <div class="space-y-3">
                <div data-schedule-for="3"><x-ui.field name="end_date" type="date" label="End date" :value="old('end_date', $schedule?->endDate ? substr($schedule->endDate, 0, 10) : null)" /></div>
                <div data-schedule-for="4">
                    <label for="end_day" class="mb-1.5 block text-sm font-medium text-slate-700">End day</label>
                    <select id="end_day" name="end_day" class="field-input" @error('end_day') aria-invalid="true" @enderror>
                        <option value="">Choose a day…</option>
                        @foreach (Weekday::cases() as $day)
                            <option value="{{ $day->value }}" @selected((int) old('end_day', $schedule?->dayRange?->endDay->value) === $day->value)>{{ $day->name }}</option>
                        @endforeach
                    </select>
                    @error('end_day')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                {{ $timeSelect('to_time', 'End time', $to) }}
            </div>
        </div>

        <fieldset>
            <legend class="mb-1 text-sm font-medium text-slate-700">Employees to call</legend>
            <p class="mb-2 text-xs text-slate-500">Tick the people on this schedule and use the arrows to set the calling order.</p>
            @if ($employees === [])
                <p class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">This DID has no employees yet. Add employees first, then come back to choose them.</p>
            @else
                <ol class="space-y-1.5" data-reorder>
                    @foreach ($ordered as $employee)
                        <li class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 has-checked:border-brand-300 has-checked:bg-brand-50/40" data-reorder-item>
                            <div class="flex flex-col">
                                <button type="button" class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-move="up" aria-label="Move {{ $employee->name }} up"><x-ui.icon name="chevron-up" class="size-4" /></button>
                                <button type="button" class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-move="down" aria-label="Move {{ $employee->name }} down"><x-ui.icon name="chevron-down" class="size-4" /></button>
                            </div>
                            <label class="flex flex-1 cursor-pointer items-center gap-2 text-sm text-slate-800">
                                <input type="checkbox" name="employees[]" value="{{ $employee->id }}" class="rounded border-slate-300 text-brand-600" @checked(in_array($employee->id, $chosen, true))>
                                {{ $employee->name }}
                            </label>
                        </li>
                    @endforeach
                </ol>
            @endif
            @error('employees.*')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </fieldset>
    </div>
</div>
