@extends('mpp.layouts.app')
@section('title', 'Open Batch')
@section('content')
    <div>
        <a href="{{ route('mpp.batches.index') }}" class="text-sm font-semibold text-kanmo-700">&larr; Batch Management</a>
        <h1 class="mt-3 text-3xl font-bold">Open Batch</h1>
        <p class="mt-2 text-sm text-slate-600">Create a batch for HROD preparation. This does not publish it to HOD.</p>
    </div>
    <form class="kanmo-card max-w-3xl space-y-5 p-6" method="POST" action="{{ route('mpp.batches.store') }}">
        @csrf
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div><label class="kanmo-label" for="name">Batch name</label><input class="kanmo-input" id="name"
                name="name" required maxlength="150" value="{{ old('name') }}" placeholder="MPP KRI 2027"></div>
        <div><label class="kanmo-label" for="year">Planning year</label><input class="kanmo-input" id="year"
                name="year" type="number" min="2000" max="2100" required
                value="{{ old('year', now()->year + 1) }}"></div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="kanmo-label" for="start_date">Start date</label><input class="kanmo-input" id="start_date"
                    name="start_date" type="date" required value="{{ old('start_date', now()->toDateString()) }}"></div>
            <div><label class="kanmo-label" for="due_date">HOD deadline</label><input class="kanmo-input" id="due_date"
                    name="due_date" type="date" required value="{{ old('due_date') }}"></div>
        </div>
        <div><label class="kanmo-label" for="description">Description (optional)</label>
            <textarea class="kanmo-textarea" id="description" name="description" rows="4" maxlength="2000">{{ old('description') }}</textarea>
        </div>
        <div class="flex flex-wrap gap-3 border-t border-stone-100 pt-5"><button type="submit"
                class="kanmo-btn-primary">Create Batch</button><a href="{{ route('mpp.batches.index') }}"
                class="kanmo-btn-secondary">Cancel</a></div>
    </form>
@endsection
