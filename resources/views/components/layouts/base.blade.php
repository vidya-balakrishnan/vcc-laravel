@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? "{$title} · " : '' }}{{ config('vcc.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    {{-- Apply the remembered sidebar state before the first paint. --}}
    <script>try { if (localStorage.getItem('vcc.sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed'); } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->merge(['class' => 'h-full']) }}>
    {{ $slot }}
</body>
</html>
