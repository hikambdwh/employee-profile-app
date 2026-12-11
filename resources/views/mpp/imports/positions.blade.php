@extends('mpp.layouts.app')
@section('title', 'Imported positions')
@section('content')
    <div>
        <a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch
            details</a>
        <h1 class="mt-3 text-3xl font-bold">Imported positions</h1>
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
        <div><label class="kanmo-label" for="division">Division</label><select class="kanmo-select" id="division"
                name="division">
                <option value="">All divisions</option>
                @foreach ($divisions as $division)
                    <option value="{{ $division }}" @selected(($filters['division'] ?? '') === $division)>{{ $division }}</option>
                @endforeach
            </select></div>
        <button class="kanmo-btn-primary">Filter</button><a class="kanmo-btn-secondary"
            href="{{ route('mpp.positions.index', $batch) }}">Reset</a>
    </form>
    <section class="kanmo-card space-y-4 p-5">
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead>
                    <tr class="border-b border-stone-200">
                        @foreach (['Type', 'HOD', 'Division', 'Job / Store', 'Employee', 'NIP', 'Vacant'] as $label)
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
                            <td class="px-3">{{ $p->job_code ?? $p->store_code }}</td>
                            <td class="px-3">{{ $p->employee_name }}</td>
                            <td class="px-3">{{ $p->employee_id ?? '—' }}</td>
                            <td class="px-3">{{ $p->is_vacant ? 'Y' : 'N' }}</td>
                            @foreach (\App\Models\Mpp\Position::MONTHS as $month)
                                <td class="px-2">{{ $p->{$month} === null ? '—' : ($p->{$month} ? 'Y' : 'N') }}</td>
                            @endforeach
                        </tr>
                    @empty<tr>
                            <td colspan="19" class="p-6 text-center text-slate-500">No matching positions.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $positions->links() }}
    </section>
@endsection
