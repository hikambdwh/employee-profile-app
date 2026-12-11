@extends('mpp.layouts.app')
@section('title', 'HROD Dashboard')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-kanmo-700">HROD Preparation</p>
            <h1 class="mt-1 text-3xl font-bold">MPP Dashboard</h1>
            <p class="mt-2 text-sm text-slate-600">Manage annual manpower planning batches.</p>
        </div>
        <a href="{{ route('mpp.batches.create') }}" class="kanmo-btn-primary">+ Open Batch</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ($stats as $label => $value)
            <section class="kanmo-card p-5">
                <p class="text-sm text-slate-600">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold tabular-nums">{{ number_format($value) }}</p>
            </section>
        @endforeach
    </div>
    <section class="kanmo-card p-5">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Recent batches</h2><a class="text-sm font-semibold text-kanmo-700"
                href="{{ route('mpp.batches.index') }}">View all</a>
        </div>
        @include('mpp.batches.table')
    </section>
@endsection
