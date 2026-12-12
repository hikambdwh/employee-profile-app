@extends('mpp.layouts.app')
@section('title', 'Submission monitoring')
@section('register-heading')
<div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch details</a><h1 class="mt-3 text-3xl font-bold">Submission monitoring</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · Progress is measured by HO division and Store brand, not by number of HOD accounts.</p></div>
@endsection
@section('content')
@if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800">{{ $errors->first() }}</div>@endif
@php($completed = $groups->filter(fn ($g) => $g['locked'])->count())
<div class="mpp-count-strip">
@foreach(['Total groups' => $groups->count(), 'Submitted' => $completed, 'Outstanding' => $groups->count() - $completed] as $label => $count)
<section class="kanmo-card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold">{{ $count }}</p></section>
@endforeach
</div>
@if($groups->isNotEmpty() && $completed === $groups->count())<p class="rounded-xl bg-emerald-50 p-4 text-emerald-800">All groups submitted. Ready for HROD review; the batch remains in HOD Update.</p>@endif
<section class="kanmo-card space-y-4 p-5">
<h2 class="text-lg font-semibold">Group status</h2>
<div tabindex="0" role="region" aria-label="Group submission status" class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b"><th class="p-3">Group</th><th class="p-3">Assigned HODs</th><th class="p-3">Status</th><th class="p-3">Last activity</th><th class="p-3">Action</th></tr></thead><tbody>
@foreach($groups as $group)
@php($a = $group['assignment'])
@php($event = $group['event'])
<tr class="border-b align-top"><td class="p-3 font-semibold">{{ $a->scope_type }} · {{ $a->division }}</td><td class="p-3">{{ $group['members']->map(fn ($m) => $m->user?->name)->filter()->join(', ') }}</td><td class="p-3"><x-mpp.status :status="$event?->action ?? 'OPEN'" /></td><td class="p-3">{{ $event?->action ?? '—' }}<br>{{ $event?->actor?->name ?? '—' }}<br>{{ $event?->created_at?->format('d M Y H:i:s') }}</td><td class="p-3">
@if($group['locked'] && $canReopen)
<details @if($errors->any()) open @endif><summary>Reopen group</summary><form method="POST" action="{{ route('mpp.batches.submissions.reopen', [$batch, $a->id]) }}" class="space-y-2">@csrf
<input type="hidden" name="expected_event_id" value="{{ $event->id }}">
<label class="sr-only" for="reason-{{ $a->id }}">Reopen reason</label><textarea class="kanmo-textarea" id="reason-{{ $a->id }}" name="reason" maxlength="2000" rows="2" placeholder="Reopen reason" required></textarea>
<button class="kanmo-btn-secondary">Reopen</button></form></details>
@else<span class="text-xs text-slate-500">—</span>@endif
</td></tr>
@endforeach
</tbody></table></div>
</section>
<section class="kanmo-card space-y-4 p-5">
<h2 class="text-lg font-semibold">Submission activity log</h2>
<p class="text-sm text-slate-500">Each submit and reopen is retained, including earlier submissions.</p>
<div tabindex="0" role="region" aria-label="Submission activity" class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b"><th class="p-3">Time</th><th class="p-3">Group</th><th class="p-3">Activity</th><th class="p-3">Performed by</th><th class="p-3">Positions</th><th class="p-3">Dec HC</th><th class="p-3">Reason</th></tr></thead><tbody>
@forelse($events as $event)
<tr class="border-b"><td class="p-3">{{ $event->created_at?->format('d M Y H:i:s') }}</td><td class="p-3">{{ $event->scope_type }} · {{ $event->scope_name }}</td><td class="p-3">{{ $event->action }}</td><td class="p-3">{{ $event->actor?->name ?? 'Unknown' }}</td><td class="p-3">{{ $event->position_count }}</td><td class="p-3">{{ $event->december_headcount }}</td><td class="p-3 whitespace-pre-wrap">{{ $event->reason ?? '—' }}</td></tr>
@empty<tr><td colspan="7" class="p-5 text-center text-slate-500">No submission activity yet.</td></tr>@endforelse
</tbody></table></div>
{{ $events->links() }}
</section>
@endsection
