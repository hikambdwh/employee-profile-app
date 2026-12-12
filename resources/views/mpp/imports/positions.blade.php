@extends('mpp.layouts.app')
@section('title', 'Imported positions')
@section('register-heading')
    <div>
        <a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch
            details</a>
        <h1 class="mt-3 text-3xl font-bold">Imported positions</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · {{ $positions->total() }} matching positions</p>
    </div>
@endsection
@section('content')
    <form method="GET" class="kanmo-card flex flex-wrap items-end gap-4 p-5">
        <div><label class="kanmo-label" for="type">Position type</label><select class="kanmo-select" id="type"
                name="type">
                <option value="">All types</option>
                @foreach (['HO', 'STORE'] as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="kanmo-label" for="division">Division</label><select class="kanmo-select" id="division"
                name="division">
                <option value="">All divisions</option>
                @foreach ($divisions as $division)
                    <option value="{{ $division }}" @selected(($filters['division'] ?? '') === $division)>{{ $division }}</option>
                @endforeach
            </select></div>
        <button class="kanmo-btn-primary">Filter</button><a class="kanmo-btn-secondary"
            href="{{ route('mpp.positions.index', $batch) }}">Reset</a>
    </form>
    @include('mpp.partials.register', ['editable' => false])
@endsection
