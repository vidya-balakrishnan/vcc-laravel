@props(['user', 'size' => 'md'])
@php
    $sizes = ['sm' => 'size-8 text-xs', 'md' => 'size-10 text-sm', 'lg' => 'size-16 text-xl'];
    $palette = ['bg-brand-100 text-brand-800', 'bg-emerald-100 text-emerald-800', 'bg-amber-100 text-amber-800', 'bg-violet-100 text-violet-800', 'bg-rose-100 text-rose-800', 'bg-cyan-100 text-cyan-800'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full font-semibold ' . $sizes[$size] . ' ' . $palette[$user->id % count($palette)]]) }} aria-hidden="true">{{ $user->initials() }}</span>
