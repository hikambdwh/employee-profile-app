@extends('mpp.layouts.app')
@section('title', $batch->name)
@section('content')
    <div><a href="{{ route('mpp.batches.index') }}" class="text-sm font-semibold text-kanmo-700">&larr; Batch Management</a>
        <h1 class="mt-3 text-3xl font-bold">{{ $batch->name }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $batch->year }} · {{ str_replace('_', ' ', $batch->status) }}</p>
    </div>
    <section class="kanmo-card p-6">
        <h2 class="text-lg font-semibold">Batch details</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-slate-500">Start date</dt>
                <dd>{{ $batch->start_date?->format('d M Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">HOD deadline</dt>
                <dd>{{ $batch->due_date?->format('d M Y') ?? '—' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-sm text-slate-500">Description</dt>
                <dd class="whitespace-pre-wrap">{{ $batch->description ?? '—' }}</dd>
            </div>
        </dl>
    </section>
    <div class="mpp-count-strip">
        @foreach (['Imports' => $batch->imports_count, 'Working positions' => $batch->positions_count, 'Baseline positions' => $batch->baseline_positions_count, 'HOD memberships' => $batch->assignments_count] as $label => $count)
            <section class="kanmo-card p-5">
                <p class="text-sm text-slate-600">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold">{{ $count }}</p>
            </section>
        @endforeach
    </div>
    <section class="kanmo-card space-y-4 p-6">
        <h2 class="text-lg font-semibold">HROD Preparation · Excel import</h2>
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif
        @if (in_array($batch->status, ['DRAFT', 'HROD_PREPARATION'], true) && !$batch->published_at && !$batch->closed_at && !$batch->positions_count)
            <form method="POST" x-data="{ uploading: false }" @submit="uploading = true" enctype="multipart/form-data" action="{{ route('mpp.imports.store', $batch) }}"
                class="space-y-4">
                @csrf
                <label class="kanmo-label" for="workbook">MPP template (.xlsx)</label>
                <input class="kanmo-input" type="file" name="workbook" id="workbook" accept=".xlsx" required>
                <p class="text-xs text-slate-500">Required sheets: HO-MPP and STORE DETAILS-MPP. Max 20 MB. Upload validates
                    the file before saving positions.</p>
                <button class="kanmo-btn-primary" type="submit" :disabled="uploading"><span x-show="!uploading">Upload &amp; validate</span><span x-cloak x-show="uploading" role="status">Uploading and validating&hellip;</span></button>
            </form>
        @else
            <p class="text-sm text-slate-600">A new import is not available for this batch. Existing working positions are
                protected from overwrite.</p>
        @endif
        @if ($batch->positions_count)
            <a href="{{ route('mpp.positions.index', $batch) }}" class="kanmo-btn-secondary">Review imported positions</a>
        @endif
        <div class="border-t border-stone-100 pt-4">
            <h3 class="font-semibold">Recent uploads</h3>
            @forelse($batch->imports()->latest('id')->limit(10)->get() as $upload)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 py-3 text-sm">
                    <span class="break-all">{{ $upload->original_filename }} · {{ $upload->status }}</span>
                    <a class="font-semibold text-kanmo-700"
                        href="{{ route('mpp.imports.show', [$batch, $upload]) }}">Details</a>
                </div>
            @empty
                <p class="mt-2 text-sm text-slate-500">No uploads yet.</p>
            @endforelse
        </div>
        <p class="text-xs text-slate-500">Imported positions remain private to HROD until publication.</p>
    </section>
    <section class="kanmo-card space-y-4 p-6">
        <h2 class="text-lg font-semibold">HOD assignment &amp; publication</h2>
        @if ($batch->published_at)
            <p class="text-sm text-emerald-700">Published {{ $batch->published_at->format('d M Y H:i') }}. Baseline
                snapshot is locked.</p>
            <a href="{{ route('mpp.assignments.index', $batch) }}" class="kanmo-btn-secondary">View HOD assignments</a>
            <a href="{{ route('mpp.batches.changes', $batch) }}" class="kanmo-btn-secondary">Baseline comparison &amp; audit log</a>
            <a href="{{ route('mpp.batches.submissions', $batch) }}" class="kanmo-btn-secondary">Submission monitoring &amp; activity log</a>
        @elseif($batch->positions_count && in_array($batch->status, ['DRAFT', 'HROD_PREPARATION'], true))
            <p class="text-sm text-slate-600">Assign at least one HOD to each HO division and Store brand before publishing
                the batch.</p>
            <a href="{{ route('mpp.assignments.index', $batch) }}" class="kanmo-btn-primary">Set HOD Assignment</a>
        @else
            <p class="text-sm text-slate-500">Confirm an Excel import before assigning HODs.</p>
        @endif
    </section>
@endsection
