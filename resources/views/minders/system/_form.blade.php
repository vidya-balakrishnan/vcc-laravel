@php
    $editing = $minder->exists;
    $local = fn (?\DateTimeInterface $t) => $t ? \Carbon\CarbonImmutable::instance($t)->setTimezone($zone)->format('Y-m-d\TH:i') : '';
    $frequency = (int) old('frequency', $minder->minderType);
    $days = old('days', $editing ? $minder->days() : ['mon', 'tue', 'wed', 'thu', 'fri']);
@endphp
@include('minders._read-only')
@include('admin.partials.form-errors')

<div class="space-y-6" data-minder-form>
    <section class="card">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 class="font-semibold text-slate-900">Announcement</h2>
                <p class="mt-1 text-sm text-slate-500">Who gets the email and what it says.</p>
            </div>
            <div class="space-y-5 md:col-span-2">
                @if ($editing)
                    <div>
                        <p class="mb-1.5 text-sm font-medium text-slate-700">Name</p>
                        <p class="rounded-lg bg-slate-50 px-3 py-2.5 text-sm text-slate-700 ring-1 ring-slate-200">{{ $minder->name }}</p>
                        <p class="mt-1.5 text-xs text-slate-500">The name can't be changed after the minder is created.</p>
                    </div>
                @else
                    <x-ui.field name="name" label="Name" :value="old('name')" maxlength="100" required />
                @endif
                <x-ui.field name="email" label="Email to" :value="old('email', str_replace(',', ', ', (string) $minder->email))" maxlength="500" required hint="Separate several addresses with commas. Use addresses configured in Motion." />
                <div>
                    <label for="announcement" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-slate-700">Message <span class="text-rose-500" aria-hidden="true">*</span></label>
                    <textarea id="announcement" name="announcement" rows="5" maxlength="5000" required class="field-input" @error('announcement') aria-invalid="true" @enderror>{{ old('announcement', $minder->announcement) }}</textarea>
                    @error('announcement')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="grid gap-6 p-6 md:grid-cols-3">
            <div>
                <h2 class="font-semibold text-slate-900">Schedule</h2>
                <p class="mt-1 text-sm text-slate-500">Times are in {{ \App\Domain\Calls\CallTimeZones::label((string) $site->tz ?: $zone->getName()) }}.</p>
            </div>
            <div class="space-y-5 md:col-span-2">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="start" type="datetime-local" label="Start" :value="old('start', $local($minder->startDate))" required />
                    <x-ui.field name="end" type="datetime-local" label="End" :value="old('end', $local($minder->endDate))" hint="Optional." />
                </div>
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Frequency <span class="text-rose-500" aria-hidden="true">*</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($frequencies as $option)
                            <label class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                                <input type="radio" name="frequency" value="{{ $option->value }}" class="sr-only" @checked($frequency === $option->value) data-frequency data-uses-days="{{ $option->usesDays() ? '1' : '0' }}">{{ $option->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('frequency')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </fieldset>
                <div data-show-for-frequency="2" @if ($frequency !== 2) hidden @endif>
                    <x-ui.field name="repeat_hours" type="number" label="Repeat for (hours)" :value="old('repeat_hours', $minder->repeatHours ?: '')" min="1" max="24" hint="Runs every hour from the start time, for this many hours." />
                </div>
                <fieldset data-show-for-frequency="2,3" @if (! in_array($frequency, [2, 3], true)) hidden @endif>
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Days</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Domain\Minders\MinderSchedule::DAYS as $day)
                            <label class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                                <input type="checkbox" name="days[]" value="{{ $day }}" class="sr-only" @checked(in_array($day, (array) $days, true))>{{ ucfirst($day) }}
                            </label>
                        @endforeach
                    </div>
                    @error('days')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </fieldset>
                <label class="flex items-center gap-3">
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" value="1" class="size-4 accent-brand-600" @checked((bool) old('active', $minder->active))>
                    <span class="text-sm font-medium text-slate-700">Active <span class="font-normal text-slate-500">— switched-off minders don't send</span></span>
                </label>
            </div>
        </div>
    </section>
</div>

@include('admin.partials.form-actions', ['cancel' => route('minders.system.index'), 'editing' => $editing, 'createLabel' => 'Add minder'])
