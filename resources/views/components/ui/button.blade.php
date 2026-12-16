@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'loading' => null])
@php
    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-sm hover:bg-brand-700 focus-visible:outline-brand-600',
        'secondary' => 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 shadow-xs hover:bg-slate-50',
        'danger' => 'bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:outline-rose-600',
        'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
        'danger-ghost' => 'text-rose-600 hover:bg-rose-50',
    ];
    $sizes = ['sm' => 'px-2.5 py-1.5 text-xs gap-1.5', 'md' => 'px-3.5 py-2 text-sm gap-2', 'lg' => 'px-4 py-2.5 text-sm gap-2'];
    $classes = 'inline-flex items-center justify-center rounded-lg font-semibold transition disabled:cursor-wait disabled:opacity-70 '
        . $variants[$variant] . ' ' . $sizes[$size];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4" />@endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }} @if ($loading) data-loading-text="{{ $loading }}" @endif>
        <svg data-spinner hidden class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4" />@endif
        <span data-label>{{ $slot }}</span>
    </button>
@endif
