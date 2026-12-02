@props(['label', 'value'])
@php($displayValue = min(max((float) $value, 0), 100))
<div {{ $attributes->class(['admin-progress']) }}>
    <div class="admin-progress__meta">
        <span>{{ $label }}</span>
        <span>{{ number_format($displayValue, 2, ',', '.') }}%</span>
    </div>
    <div class="admin-progress__track" role="progressbar" aria-label="{{ $label }}"
        aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $displayValue }}">
        <div class="admin-progress__fill" style="width: {{ $displayValue }}%"></div>
    </div>
</div>
