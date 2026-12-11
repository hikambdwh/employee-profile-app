@extends('mpp.layouts.app')
@section('title', 'My assigned positions')
@section('content')
    @if(!$canEdit)<p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Planning is read-only for this account.</p>@endif
    <div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.hod.index') }}">&larr; HOD Workspace</a>
        <h1 class="mt-3 text-3xl font-bold">My assigned positions</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · {{ $positions->total() }} matching positions</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        @if($canAdd)<a class="kanmo-btn-primary" href="{{ route('mpp.hod.positions.create', [$batch, 'assignment' => $filters['assignment'] ?? null]) }}">+ Add Employee / VACANT</a>@endif
        <p class="text-sm text-slate-600">Changes are shared with other HODs assigned to the same group.</p>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach(['Total positions' => $stats->total, 'Vacant positions' => $stats->vacant, 'December headcount' => $stats->december] as $label => $count)
            <section class="kanmo-card p-4"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold">{{ (int) $count }}</p></section>
        @endforeach
    </div>
    @if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800">{{ $errors->first() }}</div>@endif
    <section class="kanmo-card space-y-4 p-5">
        <h2 class="text-lg font-semibold">Group submission</h2>
        <p class="text-sm text-slate-600">Submitting a group locks every position in that group for all assigned HODs. Other groups stay open. Save all edits before submitting.</p>
        @foreach($groups as $group)
            @php($a = $group['assignment'])
            @php($event = $group['event'])
            <div class="space-y-2 border-t border-stone-200 pt-3">
                <p class="font-semibold">{{ $a->scope_type }} · {{ $a->division }} — {{ $group['locked'] ? 'SUBMITTED' : 'OPEN' }}</p>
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
            </div>
        @endforeach
    </section>
    <form method="GET" class="kanmo-card flex flex-wrap items-end gap-4 p-5">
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
    <section class="kanmo-card space-y-4 p-5">
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead>
                    <tr class="border-b border-stone-200">
                        @foreach (['Type', 'HOD', 'Division', 'Brand', 'Job / Store', 'Employee', 'NIP', 'Vacant'] as $label)
                            <th class="px-3 py-2">{{ $label }}</th>
                        @endforeach
                        @foreach (\App\Models\Mpp\Position::MONTHS as $month)
                            <th class="px-2 py-2">{{ ucfirst(substr($month, 0, 3)) }}</th>
                        @endforeach
                        @if($canEdit)<th class="px-3 py-2">Action</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($positions as $p)
                        <tr class="border-b border-stone-100">
                            <td class="px-3 py-2">{{ $p->position_type }}</td>
                            <td class="px-3">{{ $p->hod_name ?? '—' }}</td>
                            <td class="px-3">{{ $p->division }}</td>
                            <td class="px-3">{{ $p->brand ?? '—' }}</td>
                            <td class="px-3">{{ $p->job_code ?? $p->store_code }}</td>
                            <td class="px-3">{{ $p->employee_name }}</td>
                            <td class="px-3">{{ $p->employee_id ?? '—' }}</td>
                            <td class="px-3">{{ $p->is_vacant ? 'Y' : 'N' }}</td>
                            @foreach (\App\Models\Mpp\Position::MONTHS as $month)
                                <td class="px-2">{{ $p->{$month} === null ? '—' : ($p->{$month} ? 'Y' : 'N') }}</td>
                            @endforeach
                            @if($canEdit)<td class="px-3 py-2">
                                @if($openKeys->containsStrict(\App\Services\Mpp\ScopeSubmissionService::key($p->position_type, $p->position_type === 'HO' ? $p->division : (string)$p->brand)))
                                    <a class="font-semibold text-kanmo-700" href="{{ route('mpp.hod.positions.edit', [$batch, $p]) }}">Manage</a>
                                @else<span class="text-xs text-slate-500">Locked</span>@endif
                            </td>@endif
                        </tr>
                    @empty<tr>
                            <td colspan="{{ $canEdit ? 21 : 20 }}" class="p-6 text-center text-slate-500">No matching positions.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $positions->links() }}
    </section>
@endsection
