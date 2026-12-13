@extends(request()->boolean('panel') ? 'mpp.layouts.drawer' : 'mpp.layouts.app')
@section('title', 'Add position')
@section('register-heading')
<div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.hod.batches.show', $batch) }}">&larr; My assigned positions</a><h1 class="mt-3 text-3xl font-bold">Add Employee / VACANT</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->name }}</p></div>
@endsection
@section('content')
@if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="GET" action="{{ route('mpp.hod.positions.create', $batch) }}" class="kanmo-card flex flex-wrap items-end gap-3 p-5">
    @if(request()->boolean('panel'))<input type="hidden" name="panel" value="1">@endif
    <div class="min-w-0 flex-1"><label class="kanmo-label" for="assignment">Assigned division/brand</label><select class="kanmo-select" name="assignment" id="assignment" required><option value="">Select division/brand</option>
        @foreach($assignments as $a)<option value="{{ $a->id }}" @selected($assignment?->id === $a->id)>{{ $a->scope_type }} · {{ $a->division }}</option>@endforeach
    </select></div><button class="kanmo-btn-secondary">Choose division/brand</button>
</form>
@if($assignment)
<form method="POST" action="{{ route('mpp.hod.positions.store', $batch) }}" class="kanmo-card space-y-5 p-6">
    @csrf
    <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
    <h2 class="text-lg font-semibold">{{ $assignment->scope_type }} · {{ $assignment->division }}</h2>
    @include('mpp.hod.identity-fields')
    <h2 class="border-t pt-4 font-semibold">Position information</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        @php($fields = $assignment->scope_type === 'HO' ? ['job_code' => ['Job code', 100, true], 'cost_center' => ['Cost center', 150, false], 'pnl_mapping' => ['PnL mapping', 100, false], 'department' => ['Department', 150, false], 'brand' => ['HO brand (descriptive)', 150, false], 'job_grade' => ['Job grade', 100, false], 'reporting_manager' => ['Reporting manager', 200, false], 'job_title' => ['Job title', 150, false]] : ['division' => ['Division', 150, true], 'store_code' => ['Store code', 100, true], 'store_status' => ['Store status', 50, false], 'mall' => ['Mall', 200, false], 'employee_status' => ['Employee status', 50, false], 'job_title' => ['Budgeted title', 150, true]])
        @foreach($fields as $field => [$label, $length, $required])
            <div><label class="kanmo-label" for="{{ $field }}">{{ $label }}</label><input class="kanmo-input" id="{{ $field }}" name="{{ $field }}" maxlength="{{ $length }}" value="{{ old($field) }}" @if($required) required @endif></div>
        @endforeach
    </div>
    <div><label class="kanmo-label" for="remarks">Position remarks</label><textarea class="kanmo-textarea" id="remarks" name="remarks" maxlength="12000" rows="3">{{ old('remarks') }}</textarea></div>
    <h2 class="border-t pt-4 font-semibold">Monthly planning</h2>
    @include('mpp.hod.month-fields')
    <div><label class="kanmo-label" for="reason">Change reason (optional)</label><textarea class="kanmo-textarea" id="reason" name="reason" maxlength="2000" rows="3">{{ old('reason') }}</textarea></div>
    <button type="submit" class="kanmo-btn-primary">Add position</button>
</form>
@endif
@endsection
