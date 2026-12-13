@extends('mpp.layouts.app')
@section('title', 'Planning update unavailable')
@section('content')
<section class="kanmo-card space-y-4 p-6">
    <h1>Planning update unavailable</h1>
    <p role="alert">{{ $message ?: 'Planning data changed. Reload the workspace to review the latest version.' }}</p>
    @if(request()->routeIs('mpp.hod.*'))
        <a class="kanmo-btn-primary" href="{{ route('mpp.hod.batches.show', request()->route('batch')) }}">Reload assigned positions</a>
    @else
        <a class="kanmo-btn-primary" href="{{ route('mpp.batches.show', request()->route('batch')) }}">Reload batch details</a>
    @endif
</section>
@endsection
