@props(['tone' => 'info', 'title' => null])
@php
    $tone = in_array($tone, ['info', 'success', 'warning', 'danger'], true) ? $tone : 'info';
    $icon = match ($tone) { 'success' => 'check', 'warning', 'danger' => 'warning', default => 'info' };
@endphp
<div {{ $attributes->class(['admin-alert']) }} data-tone="{{ $tone }}" role="{{ $tone === 'danger' ? 'alert' : 'status' }}">
    <x-admin.icon :name="$icon" class="admin-alert__icon" />
    <div>
        @if ($title)<p class="admin-alert__title">{{ $title }}</p>@endif
        <div class="admin-alert__body">{{ $slot }}</div>
    </div>
</div>
