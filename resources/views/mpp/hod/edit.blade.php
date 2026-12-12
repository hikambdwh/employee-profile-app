@extends(request()->boolean('panel') ? 'mpp.layouts.drawer' : 'mpp.layouts.app')
@section('title', 'Manage position')
@section('register-heading')
<div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.hod.batches.show', [$batch] + request()->only(['assignment', 'type', 'division', 'page'])) }}">&larr; My assigned positions</a><h1 class="mt-3 text-3xl font-bold">Manage position</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · {{ $position->position_type }} · {{ $position->position_type === 'HO' ? $position->division : $position->brand }}</p></div>
@endsection
@section('content')
@if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="kanmo-card p-5"><p class="text-sm text-slate-500">Current job holder</p><h2 class="text-xl font-bold">{{ $position->employee_name }}</h2><p class="text-sm">{{ $position->employee_id ?? '—' }} · {{ $position->job_code ?? $position->store_code ?? '—' }} · {{ $position->job_title ?? $position->department ?? '—' }}</p><p class="mt-2 text-xs text-slate-500">Position identity, division/brand, and baseline remain unchanged when replacing the job holder.</p></section>
<form method="POST" action="{{ route('mpp.hod.positions.replace', [$batch, $position] + request()->only(['assignment', 'type', 'division', 'page'])) }}" class="kanmo-card space-y-4 p-6">
    @csrf @method('PUT')
    <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    <h2 class="text-lg font-semibold">Replace Employee / Set VACANT</h2>
    @include('mpp.hod.identity-fields')
    <div><label class="kanmo-label" for="replace_reason">Reason (optional)</label><textarea class="kanmo-textarea" id="replace_reason" name="reason" maxlength="2000" rows="2">{{ old('reason') }}</textarea></div>
    <button class="kanmo-btn-primary">Save job holder</button>
</form>
<form method="POST" action="{{ route('mpp.hod.positions.monthly', [$batch, $position] + request()->only(['assignment', 'type', 'division', 'page'])) }}" class="kanmo-card space-y-4 p-6">
    @csrf @method('PUT')
    <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    <h2 class="text-lg font-semibold">Monthly Planning</h2>
    @include('mpp.hod.month-fields')
    <div><label class="kanmo-label" for="monthly_reason">Reason (optional)</label><textarea class="kanmo-textarea" id="monthly_reason" name="reason" maxlength="2000" rows="2">{{ old('reason') }}</textarea></div>
    <button class="kanmo-btn-primary">Save monthly planning</button>
</form>
<details class="mpp-removal" @if(old('_method') === 'DELETE') open @endif><summary>Delete position</summary>
<form method="POST" action="{{ route('mpp.hod.positions.destroy', [$batch, $position] + request()->only(['assignment', 'type', 'division', 'page'])) }}" class="kanmo-card space-y-4 border border-rose-200 p-6">
    @csrf @method('DELETE')
    <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    <h2 class="text-lg font-semibold text-rose-700">Delete Position</h2>
    <p class="text-sm">Removes this position and its manpower requirement from all months. Other HODs sharing this division/brand will see the same change. Baseline and audit history are retained.</p>
    <div><label class="kanmo-label" for="delete_reason">Deletion reason (required)</label><textarea class="kanmo-textarea" id="delete_reason" name="reason" required maxlength="2000" rows="3"></textarea></div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="acknowledge" value="1" required><span>I confirm permanent removal of {{ $position->employee_name }} from {{ $position->position_type }} &middot; {{ $position->position_type === 'HO' ? $position->division : $position->brand }}.</span></label>
    <button type="submit" class="rounded-lg bg-rose-700 px-4 py-2 font-semibold text-white">Delete position</button>
</form>
</details>
@endsection
