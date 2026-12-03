@props(['name'])
@php
    $paths = [
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'close' => 'M6 6l12 12M6 18L18 6',
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'report' => 'M4 3v18h17M8 16v-5M13 16V7M18 16V4',
        'upload' => 'M12 16V3m-5 5 5-5 5 5M4 15v5h16v-5',
        'download' => 'M12 3v13m-5-5 5 5 5-5M4 17v4h16v-4',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8m8 .13a4 4 0 0 1 0 7.75',
        'form' => 'M8 3H5v18h14V3h-3M8 2h8v4H8zM8 10h8M8 14h8M8 18h5',
        'logout' => 'M9 21H3V3h6m5 4 5 5-5 5m-7-5h12',
        'chevron' => 'm6 9 6 6 6-6',
        'search' => 'M21 21l-5-5M10 3a7 7 0 1 0 0 14 7 7 0 0 0 0-14',
        'check' => 'm5 12 4 4L19 6',
        'info' => 'M12 11v6m0-10v.01M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20',
        'warning' => 'M12 9v4m0 4v.01M10.3 3.8 1.8 18.5A1 1 0 0 0 2.7 20h18.6a1 1 0 0 0 .9-1.5L13.7 3.8a2 2 0 0 0-3.4 0',
        'spinner' => 'M21 12a9 9 0 1 1-9-9',
    ];
@endphp
<svg {{ $attributes->class(['admin-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="{{ $paths[$name] ?? $paths['info'] }}" />
</svg>
