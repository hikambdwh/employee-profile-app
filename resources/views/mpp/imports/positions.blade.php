@extends('mpp.layouts.app')
@section('title', 'Imported positions')
@section('register-heading')
    <div data-register-heading>
        <a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch
            details</a>
        <h1 class="mt-3 text-3xl font-bold">Imported positions</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · {{ $positions->total() }} matching positions</p>
    </div>
@endsection
@section('content')
    @include('mpp.partials.register', ['editable' => false])
@endsection
