@extends('mpp.layouts.app')
@section('title', 'Baseline comparison and audit log')
@section('register-heading')
<div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch details</a><h1 class="mt-3 text-3xl font-bold">Baseline comparison &amp; audit log</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · All positions in this batch (no duplicate counts for shared HODs)</p></div>
@endsection
@section('content')
<div class="mpp-count-strip">
@foreach(['Baseline positions' => $baseline->total, 'Working positions' => $working->total, 'Position variance' => $working->total - $baseline->total] as $label => $count)
<section class="kanmo-card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold">{{ $count }}</p></section>
@endforeach
</div>
<section tabindex="0" aria-label="Monthly headcount comparison" class="kanmo-card overflow-x-auto p-5">
<h2 class="mb-4 text-lg font-semibold">Monthly headcount (Y)</h2>
<table class="w-full whitespace-nowrap text-left text-sm"><thead><tr><th scope="row">Quarter</th>@foreach(range(1,4) as $quarter)<th scope="colgroup" colspan="3" class="p-2">Q{{ $quarter }}</th>@endforeach</tr><tr><th class="p-2">Planning</th>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<th class="p-2">{{ ucfirst(substr($month, 0, 3)) }}</th>@endforeach</tr></thead><tbody>
@foreach(['Baseline' => $baseline, 'Working' => $working] as $label => $row)<tr class="border-t"><th class="p-2">{{ $label }}</th>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<td class="p-2">{{ (int)$row->{$month} }}</td>@endforeach</tr>@endforeach
<tr class="border-t"><th class="p-2">Variance</th>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<td class="p-2">{{ (int)$working->{$month} - (int)$baseline->{$month} }}</td>@endforeach</tr></tbody></table>
</section>
<section class="kanmo-card space-y-4 p-5">
<h2 class="text-lg font-semibold">Change history</h2>
<form method="GET" class="flex flex-wrap items-end gap-3"><div><label class="kanmo-label" for="action">Action</label><select class="kanmo-select" id="action" name="action"><option value="">All actions</option>@foreach(['ADD','REPLACE','DELETE','UPDATE_MONTHLY','UPDATE_POSITION'] as $action)<option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>@endforeach</select></div><button class="kanmo-btn-secondary">Filter</button></form>
@forelse($logs as $log)
<details class="rounded-lg border border-stone-200 p-3">
<summary class="cursor-pointer font-semibold">{{ $log->action }} · {{ $log->actor?->name ?? 'Unknown' }} · {{ $log->created_at?->format('d M Y H:i:s') }}</summary>
<p class="mt-2 break-all text-xs text-slate-500">Position: {{ $log->position_key }}</p><p class="mt-2 whitespace-pre-wrap text-sm">Reason: {{ $log->reason ?? '—' }}</p>
@php
    $before = $log->old_values ?? [];
    $after = $log->new_values ?? [];
    $fields = array_unique(array_merge(array_keys($before), array_keys($after)));
@endphp
<div class="mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Position change details">
<table class="w-full text-left text-sm">
    <thead><tr><th scope="col" class="p-2">Field</th><th scope="col" class="p-2">Before</th><th scope="col" class="p-2">After</th></tr></thead>
    <tbody>
        @foreach($fields as $field)
            <tr class="border-b"><th scope="row" class="p-2">{{ ucfirst(str_replace('_', ' ', $field)) }}</th>
                @foreach([$before[$field] ?? null, $after[$field] ?? null] as $value)
                    <td class="p-2 break-words">{{ $value === null ? '—' : (is_bool($value) ? ($value ? 'true' : 'false') : $value) }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</div>
</details>
@empty<p class="text-sm text-slate-500">No changes recorded.</p>@endforelse
{{ $logs->links() }}
</section>
@endsection
