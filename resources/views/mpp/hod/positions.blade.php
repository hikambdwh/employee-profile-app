@extends('mpp.layouts.app')
@section('title', 'My assigned positions')
@section('register-heading')
<div class="mpp-page-head">
    <div><h1>My assigned positions</h1><p>{{ $batch->year }} · {{ $batch->name }}</p></div>
    @if($canAdd)<a class="kanmo-btn-primary" href="{{ route('mpp.hod.positions.create', [$batch, 'assignment' => $filters['assignment'] ?? null]) }}">+ Add Employee / VACANT</a>@endif
</div>
@endsection
@section('content')
@if(!$canEdit)<p role="status">Planning is read-only for this account.</p>@endif
@if($errors->any())<div class="mpp-error" role="alert">{{ $errors->first() }}</div>@endif
<div class="mpp-register-tools">
    <form method="GET" class="mpp-register-filter">
        <div><label class="kanmo-label" for="type">Position type</label><select class="kanmo-select" id="type"
                name="type">
                <option value="">All types</option>
                @foreach (['HO', 'STORE'] as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="kanmo-label" for="assignment">Assigned group</label><select class="kanmo-select" id="assignment"
                name="assignment">
                <option value="">All assigned groups</option>
                @foreach ($assignments as $assignment)
                    <option value="{{ $assignment->id }}" @selected((string) ($filters['assignment'] ?? '') === (string) $assignment->id)>{{ $assignment->scope_type }} ·
                        {{ $assignment->division }}</option>
                @endforeach
            </select></div>
        <button class="kanmo-btn-primary">Filter</button><a class="kanmo-btn-secondary"
            href="{{ route('mpp.hod.batches.show', $batch) }}">Reset</a>
    </form>
    <p class="mpp-counts"><span><b>{{ $positions->total() }}</b> positions</span><span><b>{{ (int)$stats->vacant }}</b> vacant</span><span><b>{{ (int)$stats->december }}</b> December headcount</span></p>
</div>
@include('mpp.partials.register', ['editable' => $canEdit])
    <section class="mpp-group-review">
        <h2>Group submission</h2>
        <p>{{ $groups->where('locked', true)->count() }} of {{ $groups->count() }} assigned groups submitted.</p>
        <p class="text-sm text-slate-600">Submitting a group locks every position in that group for all assigned HODs. Other groups stay open. Save all edits before submitting.</p>
        @foreach($groups as $group)
            @php($a = $group['assignment'])
            @php($event = $group['event'])
            <details class="mpp-group-row" @if((int)($filters['assignment'] ?? 0) === $a->id) open @endif>
                <summary>{{ $a->scope_type }} · {{ $a->division }} — {{ $group['locked'] ? 'SUBMITTED' : 'OPEN' }}</summary>
                @if($event)<p class="text-sm text-slate-600">{{ $event->action }} by {{ $event->actor?->name ?? 'Unknown' }} · {{ $event->created_at?->format('d M Y H:i:s') }} @if($event->reason) · {{ $event->reason }} @endif</p>@endif
                <a href="{{ route('mpp.hod.batches.show', [$batch, 'assignment' => $a->id]) }}" class="text-sm font-semibold text-kanmo-700">Review group positions</a>
                @if(!$group['locked'] && $canSubmit && (int)($filters['assignment'] ?? 0) === $a->id)
                    <form method="POST" action="{{ route('mpp.hod.submissions.submit', [$batch, $a->id]) }}" class="space-y-2">
                        @csrf
                        <input type="hidden" name="expected_event_id" value="{{ $event?->id ?? 0 }}">
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="acknowledge" value="1" required><span>I confirm this group's planning is final and will be locked for every assigned HOD.</span></label>
                        <button class="kanmo-btn-primary">Submit Planning</button>
                    </form>
                @endif
            </details>
        @endforeach
    </section>
@endsection
