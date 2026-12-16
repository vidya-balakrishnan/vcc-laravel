@php
    $editing = $minder !== null;
    $selectedType = (int) old('call_type', $minder?->callTypeId);
    $selectedContact = (int) old('contact', $minder?->contactId);
@endphp
@include('minders._read-only')
@include('admin.partials.form-errors')

<section class="card">
    <div class="grid gap-6 p-6 md:grid-cols-3">
        <div>
            <h2 class="font-semibold text-slate-900">Minder</h2>
            <dl class="mt-3 space-y-1 text-sm">
                <dt class="text-slate-500">Account</dt><dd class="font-medium text-slate-900">{{ $did->account->label() }}</dd>
                <dt class="pt-2 text-slate-500">DID</dt><dd class="font-medium text-slate-900">{{ $did->company }} <span class="font-mono text-xs text-slate-500">{{ $did->formattedNumber() }}</span></dd>
            </dl>
        </div>
        <div class="space-y-5 md:col-span-2">
            @unless ($editing)<input type="hidden" name="did" value="{{ $did->id }}">@endunless
            <div>
                <label for="call_type" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-slate-700">Call type <span class="text-rose-500" aria-hidden="true">*</span></label>
                <select id="call_type" name="call_type" class="field-input" required @error('call_type') aria-invalid="true" @enderror>
                    <option value="">Choose a call type…</option>
                    @foreach ($callTypes as $option)
                        <option value="{{ $option->id }}" @selected($selectedType === $option->id)>{{ $option->label }}</option>
                    @endforeach
                </select>
                @error('call_type')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="contact" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-slate-700">Contact <span class="text-rose-500" aria-hidden="true">*</span></label>
                <select id="contact" name="contact" class="field-input" required @error('contact') aria-invalid="true" @enderror>
                    <option value="">Choose who to remind…</option>
                    @foreach (collect($contacts)->groupBy('group') as $person => $options)
                        <optgroup label="{{ $person }}">
                            @foreach ($options as $option)
                                <option value="{{ $option->id }}" @selected($selectedContact === $option->id)>{{ $option->label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('contact')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <x-ui.field name="minutes" type="number" label="Remind after (minutes)" :value="old('minutes', $minder?->minutes)" min="1" max="999" required hint="The contact is emailed when a message of this call type is still waiting after this many minutes." />
        </div>
    </div>
</section>

@include('admin.partials.form-actions', ['cancel' => route('minders.message.index', ['account' => $did->account->id, 'did' => $did->id]), 'editing' => $editing, 'createLabel' => 'Add minder'])
