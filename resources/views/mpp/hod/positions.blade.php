@extends('mpp.layouts.app')
@section('title', 'My assigned positions')
@section('content')
    <p class="text-sm text-slate-500">
        Read-only preview. Add, replace, delete and monthly editing will be implemented in the next phase.</p>
    <div><a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.hod.index') }}">&larr; HOD Workspace</a>
        <h1 class="mt-3 text-3xl font-bold">My assigned positions</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · {{ $positions->total() }} matching positions</p>
    </div>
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
                        </tr>
                    @empty<tr>
                            <td colspan="20" class="p-6 text-center text-slate-500">No matching positions.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $positions->links() }}
    </section>
@endsection
