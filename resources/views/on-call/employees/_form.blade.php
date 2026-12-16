@php
    use App\Domain\OnCall\ContactType;
    use App\Domain\OnCall\Gender;

    $editing = $employee !== null;
    $gatewayCarrier = fn (?string $gateway) => collect($carriers)->first(fn ($c) => $gateway !== null && strcasecmp($c->address, $gateway) === 0)?->id;
    $rows = old('contacts');
    if (! is_array($rows)) {
        $rows = [];
        foreach ($employee?->contacts ?? [] as $contact) {
            $shown = $contact->editable();
            $rows['c' . $contact->id] = [
                'id' => $contact->id,
                'type' => $shown['type']?->value,
                'label' => $contact->label,
                'contact' => $shown['contact'],
                'ext' => $contact->ext,
                'carrier' => $shown['gateway'] !== null ? $gatewayCarrier($shown['gateway']) : $contact->carrierId,
            ];
        }
        $rows['new0'] = ['id' => '', 'type' => ContactType::Phone->value, 'contact' => '', 'ext' => '', 'carrier' => $defaultCarrier];
    }
@endphp
@include('on-call._read-only')
@include('admin.partials.form-errors')

<section class="card">
    <div class="grid gap-6 p-6 md:grid-cols-3">
        <div>
            <h2 class="font-semibold text-slate-900">Employee</h2>
            <dl class="mt-3 space-y-1 text-sm">
                <dt class="text-slate-500">DID</dt><dd class="font-medium text-slate-900">{{ $did->company }} <span class="font-mono text-xs text-slate-500">{{ $did->formattedNumber() }}</span></dd>
            </dl>
            <p class="mt-3 text-sm text-slate-500">Operators see employees by sort number, then name.</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-6 md:col-span-2">
            <x-ui.field name="name" label="Name" class="sm:col-span-4" :value="old('name', $employee?->name)" maxlength="255" required autofocus />
            <x-ui.field name="sort" type="number" label="Sort" class="sm:col-span-2" :value="old('sort', $employee?->sort ?? 0)" min="0" max="9999" />
            <div class="sm:col-span-3">
                <label for="gender" class="mb-1.5 block text-sm font-medium text-slate-700">Gender</label>
                <select id="gender" name="gender" class="field-input">
                    @foreach (Gender::cases() as $gender)
                        <option value="{{ $gender->value }}" @selected((int) old('gender', $employee?->gender->value ?? 0) === $gender->value)>{{ $gender->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-6">
                <label for="special_instructions" class="mb-1.5 block text-sm font-medium text-slate-700">Special instructions</label>
                <textarea id="special_instructions" name="special_instructions" rows="3" class="field-input" maxlength="20000">{{ old('special_instructions', $employee?->specialInstructions) }}</textarea>
            </div>
        </div>
    </div>

    <div class="border-t border-slate-200 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-slate-900">Contacts</h2>
                <p class="text-sm text-slate-500">Tried in this order. Leave a new row empty to skip it.</p>
            </div>
            <x-ui.button variant="secondary" size="sm" icon="plus" data-contact-add>Add contact</x-ui.button>
        </div>
        <ol class="mt-4 space-y-2" data-reorder data-contact-rows>
            @foreach ($rows as $key => $row)
                @include('on-call.employees._contact', ['key' => $key, 'row' => $row])
            @endforeach
        </ol>
        <template data-contact-template>
            @include('on-call.employees._contact', ['key' => '__KEY__', 'row' => ['id' => '', 'type' => ContactType::Phone->value, 'contact' => '', 'ext' => '', 'carrier' => $defaultCarrier]])
        </template>
    </div>
</section>

@include('admin.partials.form-actions', ['cancel' => route('on-call.index', ['account' => $did->account->id, 'did' => $did->id]), 'editing' => $editing, 'createLabel' => 'Add employee'])
