{{-- Label + control + hint + validation error, wired up for accessibility. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'readonly' => false, 'autocomplete' => null, 'icon' => null])
@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['-', ''], $name));
    $error = $errors->first($name);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));
    $isPassword = $type === 'password';
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-slate-700">
        {{ $label }}
        @if ($required)<span class="text-rose-500" aria-hidden="true">*</span>@endif
        @if ($readonly)<x-ui.icon name="lock" class="size-3.5 text-slate-400" />@endif
    </label>
    <div class="relative">
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-ui.icon :name="$icon" class="size-4.5" /></span>
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if (! $isPassword) value="{{ $value }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($required) required @endif
            @if ($readonly) readonly aria-readonly="true" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except(['class', 'id'])->merge(['class' => 'field-input' . ($icon ? ' pl-10' : '') . ($isPassword ? ' pr-11' : '')]) }}>
        @if ($isPassword)
            <button type="button" data-password-toggle="{{ $id }}" aria-pressed="false" aria-label="Show password"
                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600">
                <x-ui.icon name="eye" class="size-4.5" data-icon-show />
                <x-ui.icon name="eye-slash" class="size-4.5" data-icon-hide hidden />
            </button>
        @endif
    </div>
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-600"><x-ui.icon name="warning" class="size-3.5" />{{ $error }}</p>
    @endif
</div>
