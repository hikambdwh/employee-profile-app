@props(['title', 'subtitle' => null, 'fullWidth' => false])

<x-layout :title="$title">
    @push('admin-styles')
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @endpush

    <x-admin.shell :title="$title" :subtitle="$subtitle" :full-width="$fullWidth">
        @isset($topbarActions)
            <x-slot:topbarActions>{{ $topbarActions }}</x-slot:topbarActions>
        @endisset
        @isset($actions)
            <x-slot:actions>{{ $actions }}</x-slot:actions>
        @endisset
        {{ $slot }}
    </x-admin.shell>
</x-layout>
