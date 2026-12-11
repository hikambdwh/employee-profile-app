@extends('mpp.layouts.app')
@section('title', 'Baseline comparison and audit log')
@section('content')
<div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch details</a><h1 class="mt-3 text-3xl font-bold">Baseline comparison &amp; audit log</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · All positions in this batch (no duplicate counts for shared HODs)</p></div>
<div class="grid gap-4 sm:grid-cols-3">
@foreach(['Baseline positions' => $baseline->total, 'Working positions' => $working->total, 'Position variance' => $working->total - $baseline->total] as $label => $count)
<section class="kanmo-card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold">{{ $count }}</p></section>
@endforeach
</div>
<section class="kanmo-card overflow-x-auto p-5">
<h2 class="mb-4 text-lg font-semibold">Monthly headcount (Y)</h2>
<table class="w-full whitespace-nowrap text-left text-sm"><thead><tr><th class="p-2">Planning</th>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<th class="p-2">{{ ucfirst(substr($month, 0, 3)) }}</th>@endforeach</tr></thead><tbody>
@foreach(['Baseline' => $baseline, 'Working' => $working] as $label => $row)<tr class="border-t"><th class="p-2">{{ $label }}</th>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<td class="p-2">{{ (int)$row->{$month} }}</td>@endforeach</tr>@endforeach
<tr class="border-t"><th class="p-2">Variance</th>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<td class="p-2">{{ (int)$working->{$month} - (int)$baseline->{$month} }}</td>@endforeach</tr></tbody></table>
</section>
<section class="kanmo-card space-y-4 p-5">
<h2 class="text-lg font-semibold">Change history</h2>
<form method="GET" class="flex flex-wrap items-end gap-3"><div><label class="kanmo-label" for="action">Action</label><select class="kanmo-select" id="action" name="action"><option value="">All actions</option>@foreach(['ADD','REPLACE','DELETE','UPDATE_MONTHLY'] as $action)<option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>@endforeach</select></div><button class="kanmo-btn-secondary">Filter</button></form>
@forelse($logs as $log)
<details class="rounded-lg border border-stone-200 p-3">
<summary class="cursor-pointer font-semibold">{{ $log->action }} · {{ $log->actor?->name ?? 'Unknown' }} · {{ $log->created_at?->format('d M Y H:i:s') }}</summary>
<p class="mt-2 break-all text-xs text-slate-500">Position: {{ $log->position_key }}</p><p class="mt-2 whitespace-pre-wrap text-sm">Reason: {{ $log->reason ?? '—' }}</p>
<div class="mt-3 grid gap-3 sm:grid-cols-2">
@foreach(['Before' => $log->old_values, 'After' => $log->new_values] as $label => $values)
<div class="min-w-0"><h3 class="font-semibold">{{ $label }}</h3><dl class="mt-2 space-y-1 text-xs">@forelse($values ?? [] as $field => $value)<div class="break-words"><dt class="inline font-semibold">{{ $field }}:</dt> <dd class="inline">{{ $value === null ? '—' : (is_bool($value) ? ($value ? 'true' : 'false') : $value) }}</dd></div>@empty<dd>—</dd>@endforelse</dl></div>
@endforeach
</div>
</details>
@empty<p class="text-sm text-slate-500">No changes recorded.</p>@endforelse
{{ $logs->links() }}
</section>
@endsection
