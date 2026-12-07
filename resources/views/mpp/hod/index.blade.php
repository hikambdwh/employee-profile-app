@extends('mpp.layouts.app')
@section('title', 'HOD Workspace')
@section('content')
<div><p class="text-xs font-semibold uppercase tracking-wide text-kanmo-700">HOD Update</p><h1 class="mt-1 text-3xl font-bold">HOD Workspace</h1><p class="mt-2 text-sm text-slate-600">Only published batches assigned to your divisions are shown.</p></div>
<div class="grid gap-4">
    @forelse($batches as $batch)
        <section class="kanmo-card p-5">
            <h2 class="text-lg font-semibold">{{ $batch->name }}</h2>
            <p class="mt-2 text-sm text-slate-600">Assigned divisions: {{ $batch->assignments->pluck('division')->join(', ') }}</p>
            <p class="mt-2 text-sm text-slate-600">Positions: {{ $batch->visible_position_count }}</p>
            <p class="mt-3 text-xs text-slate-500">Position editing is not yet available.</p>
        </section>
    @empty
        <section class="kanmo-card p-8 text-center text-slate-600">No published MPP batches are assigned to you yet.</section>
    @endforelse
</div>
{{ $batches->links() }}
@endsection
