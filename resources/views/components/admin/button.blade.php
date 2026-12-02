@props(['variant' => 'secondary', 'href' => null, 'type' => 'button', 'disabled' => false, 'loading' => false])
@php
    $variant = in_array($variant, ['primary', 'secondary', 'ghost', 'danger'], true) ? $variant : 'secondary';
    $unavailable = $disabled || $loading;
@endphp
@if ($href !== null)
    <a @if (!$unavailable) href="{{ $href }}" @else role="link" aria-disabled="true" tabindex="-1" @endif
        @if ($loading) aria-busy="true" @endif
        {{ $attributes->class(['admin-button', 'admin-button--' . $variant]) }}>
        @if ($loading)<x-admin.icon name="spinner" class="admin-button__spinner" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($unavailable) @if ($loading) aria-busy="true" @endif
        {{ $attributes->class(['admin-button', 'admin-button--' . $variant]) }}>
        @if ($loading)<x-admin.icon name="spinner" class="admin-button__spinner" />@endif
        {{ $slot }}
    </button>
@endif
