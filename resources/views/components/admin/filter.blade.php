@props(['target', 'count' => 0])
<x-admin.button :data-dropdown-toggle="$target" :aria-controls="$target" {{ $attributes }}>
    {{ $slot }}
    @if ($count > 0)<span class="admin-filter-count">{{ $count }}</span>@endif
    <x-admin.icon name="chevron" />
</x-admin.button>
