@php
    use App\Domain\OnCall\ContactType;

    $type = ContactType::tryFrom((int) ($row['type'] ?? 0));
    $isNew = ($row['id'] ?? '') === '';
    $prefix = "contacts[{$key}]";
    $error = fn (string $field) => $errors->first("contacts.{$key}.{$field}");
@endphp
<li class="flex flex-wrap items-start gap-2 rounded-xl border border-slate-200 bg-white p-3" data-reorder-item data-contact-row>
    <input type="hidden" name="{{ $prefix }}[id]" value="{{ $row['id'] ?? '' }}">
    <div class="flex flex-col">
        <button type="button" class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-move="up" aria-label="Move up"><x-ui.icon name="chevron-up" class="size-4" /></button>
        <button type="button" class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-move="down" aria-label="Move down"><x-ui.icon name="chevron-down" class="size-4" /></button>
    </div>
    <div class="w-32">
        <label class="sr-only" for="contact-type-{{ $key }}">Type</label>
        @if ($type === null)
            <input type="hidden" name="{{ $prefix }}[type]" value="{{ $row['type'] ?? '' }}">
            <p class="pt-2 text-sm font-medium text-slate-700">{{ $row['label'] ?? 'Other' }}</p>
        @else
            <select id="contact-type-{{ $key }}" name="{{ $prefix }}[type]" class="field-input" data-contact-type>
                @foreach (ContactType::cases() as $option)
                    <option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
        @endif
    </div>
    <div class="min-w-48 flex-1">
        <label class="sr-only" for="contact-value-{{ $key }}">Phone number, email or mobile number</label>
        <input id="contact-value-{{ $key }}" name="{{ $prefix }}[contact]" value="{{ $row['contact'] ?? '' }}" class="field-input" maxlength="200"
            placeholder="{{ $type === ContactType::Email ? 'name@example.com' : 'Phone number' }}" @if ($error('contact')) aria-invalid="true" @endif>
        @if ($error('contact'))<p class="mt-1 text-xs font-medium text-rose-600">{{ $error('contact') }}</p>@endif
    </div>
    <div class="w-24" data-contact-for="1" @if ($type !== ContactType::Phone) hidden @endif>
        <label class="sr-only" for="contact-ext-{{ $key }}">Extension</label>
        <input id="contact-ext-{{ $key }}" name="{{ $prefix }}[ext]" value="{{ $row['ext'] ?? '' }}" class="field-input" maxlength="10" placeholder="Ext.">
    </div>
    <div class="w-56" data-contact-for="5" @if ($type !== ContactType::Text) hidden @endif>
        <label class="sr-only" for="contact-carrier-{{ $key }}">Carrier</label>
        <select id="contact-carrier-{{ $key }}" name="{{ $prefix }}[carrier]" class="field-input" @if ($error('carrier')) aria-invalid="true" @endif>
            <option value="">Carrier…</option>
            @foreach ($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected((int) ($row['carrier'] ?? 0) === $carrier->id)>{{ $carrier->name }}</option>
            @endforeach
        </select>
        @if ($error('carrier'))<p class="mt-1 text-xs font-medium text-rose-600">{{ $error('carrier') }}</p>@endif
    </div>
    @if ($isNew)
        <button type="button" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-contact-remove aria-label="Remove this row"><x-ui.icon name="x" class="size-4" /></button>
    @else
        <label class="flex items-center gap-1.5 rounded-lg px-2 py-2 text-xs font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">
            <input type="checkbox" name="{{ $prefix }}[remove]" value="1" class="rounded border-slate-300" @checked(! empty($row['remove']))> Remove
        </label>
    @endif
</li>
