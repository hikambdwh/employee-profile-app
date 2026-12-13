@extends('mpp.layouts.app')
@section('title', $section === 'positions' ? 'My assigned positions' : ($section === 'activity' ? 'Activity history' : 'Division/brand submission'))
@section('register-heading')
<div class="mpp-page-head" data-register-heading>
    <div><h1>@yield('title')</h1><p>{{ $batch->year }} · {{ $batch->name }}</p></div>
    @if($section === 'positions' && $canAdd)
        <a class="kanmo-btn-primary" data-position-drawer href="{{ route('mpp.hod.positions.create', [$batch, 'assignment' => $filters['assignment'] ?? null]) }}">+ Add position</a>
    @endif
</div>
@endsection
@section('content')
@if($errors->any() && !($section === 'positions' && $canEdit && $errors->has('workbook')))
    <div class="mpp-error" role="alert">{{ $errors->first() }}</div>
@endif
@if($section === 'submission')
    @include('mpp.hod.submission')
@elseif($section === 'activity')
    @include('mpp.partials.submission-history')
@else
    <div class="flex flex-wrap items-center gap-3" x-data>
        <a class="kanmo-btn-secondary" href="{{ route('mpp.hod.positions.download', $batch) }}">Download Excel</a>
        @if($canEdit)
            <button type="button" class="kanmo-btn-secondary" aria-haspopup="dialog" aria-controls="upload-workbook"
                x-ref="uploadButton" @click="$refs.uploadDialog.showModal()">Upload Excel</button>
            <dialog id="upload-workbook" class="submission-dialog" aria-labelledby="upload-workbook-title"
                x-ref="uploadDialog" @close="$el.querySelector('form').reset(); $refs.uploadButton.focus()"
                @if($errors->has('workbook')) x-init="$nextTick(() => $el.showModal())" @endif>
                <form method="POST" enctype="multipart/form-data" action="{{ route('mpp.hod.positions.upload', [$batch, 'type' => $activeType, 'assignment' => $filters['assignment'] ?? null]) }}">
                    @csrf
                    <h2 id="upload-workbook-title" class="text-lg font-semibold">Upload Excel</h2>
                    <p id="workbook-help">Edit a downloaded row or add a new row on the HO or Store sheet. HO uses the job code. Store uses brand, store code, budgeted title and NIP (or holder name if NIP is blank).</p>
                    <div>
                        <label for="planning-workbook" class="kanmo-label">Planning workbook (.xlsx)</label>
                        <input id="planning-workbook" class="block w-full" type="file" name="workbook" accept=".xlsx" required autofocus
                            aria-describedby="workbook-help{{ $errors->has('workbook') ? ' workbook-error' : '' }}">
                    </div>
                    @error('workbook')<p id="workbook-error" class="mpp-error" role="alert">{{ $message }}</p>@enderror
                    <div class="group-confirm-actions">
                        <button type="button" class="kanmo-btn-secondary" @click="$refs.uploadDialog.close()">Cancel</button>
                        <button type="submit" class="kanmo-btn-primary">Apply workbook</button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
    @if(!$canEdit)<p role="status">Planning is read-only for this account.</p>@endif
    <div class="workspace-summary">
        @foreach([['Total positions', $stats->total, 'users'], ['Vacant positions', $stats->vacant, 'vacant'], ['December headcount', $stats->december, 'calendar']] as [$label, $value, $icon])
            <div class="workspace-metric">
                <div><span>{{ $label }}</span><strong>{{ (int)$value }}</strong></div>
                <span class="metric-icon"><svg class="mpp-icon" aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>
            </div>
        @endforeach
    </div>
    @include('mpp.partials.register', ['editable' => $canEdit])
    @if($canEdit) @include('mpp.hod.position-drawer') @endif
@endif
@endsection
