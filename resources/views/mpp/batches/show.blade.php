@extends('mpp.layouts.app')
@section('title', $batch->name)
@section('content')
<div><a href="{{ route('mpp.batches.index') }}" class="text-sm font-semibold text-kanmo-700">&larr; Batch Management</a><h1 class="mt-3 text-3xl font-bold">{{ $batch->name }}</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->year }} · {{ str_replace('_', ' ', $batch->status) }}</p></div>
<section class="kanmo-card p-6">
    <h2 class="text-lg font-semibold">Batch details</h2>
    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
        <div><dt class="text-sm text-slate-500">Start date</dt><dd>{{ $batch->start_date?->format('d M Y') ?? '—' }}</dd></div>
        <div><dt class="text-sm text-slate-500">HOD deadline</dt><dd>{{ $batch->due_date?->format('d M Y') ?? '—' }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-sm text-slate-500">Description</dt><dd class="whitespace-pre-wrap">{{ $batch->description ?? '—' }}</dd></div>
    </dl>
</section>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach(['Imports' => $batch->imports_count, 'Working positions' => $batch->positions_count, 'Baseline positions' => $batch->baseline_positions_count, 'Assigned divisions' => $batch->assignments_count] as $label => $count)
        <section class="kanmo-card p-5"><p class="text-sm text-slate-600">{{ $label }}</p><p class="mt-2 text-2xl font-bold">{{ $count }}</p></section>
    @endforeach
</div>
<section class="kanmo-card p-6"><h2 class="text-lg font-semibold">HROD Preparation</h2><p class="mt-2 text-sm text-slate-600">Excel import, division assignment and publishing will be available in the next development phase. This batch is not automatically visible to HOD.</p></section>
@endsection
