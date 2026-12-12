@extends('mpp.layouts.app')
@section('title', $section === 'positions' ? 'My assigned positions' : ($section === 'activity' ? 'Activity history' : 'Group submission'))
@section('register-heading')
<div class="mpp-page-head" data-register-heading>
    <div><h1>@yield('title')</h1><p>{{ $batch->year }} · {{ $batch->name }}</p></div>
    @if($section === 'positions' && $canAdd)
        <a class="kanmo-btn-primary" data-position-drawer href="{{ route('mpp.hod.positions.create', [$batch, 'assignment' => $filters['assignment'] ?? null]) }}">+ Add position</a>
    @endif
</div>
@endsection
@section('content')
@if($errors->any())<div class="mpp-error" role="alert">{{ $errors->first() }}</div>@endif
@if($section === 'submission')
    @include('mpp.hod.submission')
@elseif($section === 'activity')
    @include('mpp.partials.submission-history')
@else
    @if(!$canEdit)<p role="status">Planning is read-only for this account.</p>@endif
    <div class="workspace-summary">
        @foreach([['Total positions', $stats->total, 'users'], ['Vacant positions', $stats->vacant, 'vacant'], ['December headcount', $stats->december, 'calendar']] as [$label, $value, $icon])
            <div class="workspace-metric">
                <div><span>{{ $label }}</span><strong>{{ (int)$value }}</strong></div>
                <span class="metric-icon"><svg class="mpp-icon" aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>
            </div>
        @endforeach
    </div>
    @include('mpp.partials.register', ['editable' => $canEdit])
    @if($canEdit) @include('mpp.hod.position-drawer') @endif
@endif
@endsection
