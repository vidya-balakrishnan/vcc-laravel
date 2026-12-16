@props(['color' => 'slate', 'icon' => null])
@php
    $colors = [
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-500/15',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
        'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset whitespace-nowrap ' . $colors[$color]]) }}>
    @if ($icon)<x-ui.icon :name="$icon" class="size-3.5" />@endif{{ $slot }}
</span>
