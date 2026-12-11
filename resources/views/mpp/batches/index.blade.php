@extends('mpp.layouts.app')
@section('title', 'Batch Management')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">Batch Management</h1>
            <p class="mt-2 text-sm text-slate-600">Review and create planning batches.</p>
        </div>
        <a href="{{ route('mpp.batches.create') }}" class="kanmo-btn-primary">+ Open Batch</a>
    </div>
    <section class="kanmo-card space-y-4 p-5">
        @include('mpp.batches.table')
        {{ $batches->links() }}
    </section>
@endsection
