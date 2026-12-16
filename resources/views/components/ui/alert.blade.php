@props(['type' => 'info', 'dismissible' => false])
@php
    $styles = [
        'info' => ['bg-brand-50 text-brand-900 ring-brand-200', 'info', 'text-brand-600'],
        'success' => ['bg-emerald-50 text-emerald-900 ring-emerald-200', 'check-circle', 'text-emerald-600'],
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-200', 'warning', 'text-amber-600'],
        'error' => ['bg-rose-50 text-rose-900 ring-rose-200', 'warning', 'text-rose-600'],
    ][$type];
@endphp
<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg px-4 py-3 text-sm ring-1 ring-inset transition duration-300 ' . $styles[0]]) }}>
    <x-ui.icon :name="$styles[1]" class="mt-0.5 size-5 {{ $styles[2] }}" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
