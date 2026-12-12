@props(['status'])
@php
    $label = match ($status) {
        'HOD_UPDATE' => 'HOD update',
        'HROD_PREPARATION' => 'HROD preparation',
        default => ucfirst(str_replace('_', ' ', strtolower($status))),
    };
    $tone = match ($status) {
        'SUBMITTED', 'SUCCESS', 'COMPLETED' => 'success',
        'OPEN', 'REOPENED', 'HROD_PREPARATION', 'HOD_UPDATE' => 'working',
        'FAILED' => 'danger',
        default => 'neutral',
    };
@endphp
<span class="mpp-status" data-tone="{{ $tone }}">{{ $label }}</span>
