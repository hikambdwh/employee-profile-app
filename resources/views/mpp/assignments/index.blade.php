@extends('mpp.layouts.app')
@section('title', 'Set HOD Division')
@section('content')
<div><a href="{{ route('mpp.batches.show', $batch) }}" class="text-sm font-semibold text-kanmo-700">&larr; Batch details</a><h1 class="mt-3 text-3xl font-bold">Set HOD Division</h1><p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · Assign one HOD per division, across HO and Store.</p></div>
@if($errors->any())
<div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>
@endif
<div class="grid gap-4 sm:grid-cols-3">
    @foreach(['Total divisions' => count($divisions), 'Assigned divisions' => $assignments->count(), 'Available HOD accounts' => $users->count()] as $label => $count)
    <section class="kanmo-card p-5"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold">{{ $count }}</p></section>
    @endforeach
</div>
@if($editable && $users->isEmpty())
<div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">No MPP HOD accounts are available. An authorized operator must grant the hod role before assigning divisions.</div>
@endif
<form method="POST" action="{{ route('mpp.assignments.save', $batch) }}" class="kanmo-card space-y-4 p-5">
    @csrf @method('PUT')
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 text-xs uppercase text-slate-500"><tr><th class="p-3">Division</th><th class="p-3">HOD in Excel (reference)</th><th class="p-3">Positions</th><th class="p-3">Dec HC</th><th class="p-3">Assigned account</th></tr></thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($divisions as $i => $division)
                <tr>
                    <td class="p-3 font-semibold">{{ $division }}</td>
                    <td class="p-3">{{ $sourceHods->get($division, collect())->pluck('hod_name')->unique()->join(', ') ?: '—' }}</td>
                    <td class="p-3">{{ $counts->get($division)?->total ?? 0 }}</td>
                    <td class="p-3">{{ $counts->get($division)?->december_count ?? 0 }}</td>
                    <td class="min-w-64 p-3">
                        @if($editable)
                            <input type="hidden" name="assignments[{{ $i }}][division]" value="{{ $division }}">
                            <label class="sr-only" for="hod-{{ $i }}">HOD for {{ $division }}</label>
                            <select class="kanmo-select" name="assignments[{{ $i }}][user_id]" id="hod-{{ $i }}">
                                <option value="">Not assigned</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" @selected((string)old("assignments.{$i}.user_id", $assignments->get($division)?->user_id) === (string)$user->id)>{{ $user->name }} ({{ $user->employee_id ?? 'No NIP' }})</option>
                                @endforeach
                            </select>
                        @else
                            {{ $assignments->get($division)?->user?->name ?? 'Not assigned' }}
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="p-8 text-center text-slate-500">No imported divisions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($editable)<button type="submit" class="kanmo-btn-primary">Save HOD assignments</button>@endif
</form>
<section class="kanmo-card space-y-4 p-6">
    <h2 class="text-lg font-semibold">Publish batch</h2>
    @if($batch->published_at)
        <p class="text-sm text-emerald-700">Published. Assignments and baseline are locked.</p>
    @elseif($ready)
        <p class="text-sm text-slate-600">Publishing creates one baseline copy of every working position and opens HOD access to assigned divisions. Save any changed selections above before publishing.</p>
        <form method="POST" action="{{ route('mpp.batches.publish', $batch) }}" class="space-y-4">
            @csrf
            <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="acknowledge" value="1" required class="mt-1"><span>I confirm the imported data and saved HOD assignments. Create the baseline and open HOD Update.</span></label>
            <button class="kanmo-btn-primary" type="submit">Publish Batch</button>
        </form>
    @else
        <p class="text-sm text-slate-600">Save a valid HOD assignment for every division to enable publication.</p>
    @endif
</section>
@endsection
