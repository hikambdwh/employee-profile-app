@if (request()->filled('search'))
    <p class="dashboard-search-summary">
        {{ number_format($employees->total(), 0, ',', '.') }} results for <strong>{{ request('search') }}</strong>
    </p>
@endif

<x-admin.table label="Employee profiles and completion" class="dashboard-table">
    <thead>
        <tr>
            <x-sort-heading type="number">No.</x-sort-heading>
            <x-sort-heading>Employee</x-sort-heading>
            <x-sort-heading>PIC</x-sort-heading>
            <x-sort-heading>Source</x-sort-heading>
            <x-sort-heading type="number">Employee data</x-sort-heading>
            <x-sort-heading type="number">HR data</x-sort-heading>
            <x-sort-heading type="number">Overall completion</x-sort-heading>
            <th scope="col">Details</th>
            <x-sort-heading>Employment status</x-sort-heading>
        </tr>
    </thead>
    <tbody>
        @forelse ($employees as $employee)
            <tr>
                <td>{{ $employees->firstItem() + $loop->index }}</td>
                <td class="admin-table__identity" data-sort-value="{{ $employee->display_name ?: 'Tanpa Nama' }}">
                    <strong>{{ $employee->display_name ?: 'Tanpa Nama' }}</strong>
                    <div class="admin-table__secondary">NIP {{ $employee->employee_id }}</div>
                </td>
                <td>{{ $employee->pic->name ?? '---' }}</td>
                <td>{{ $employee->sourceData->source ?? '---' }}</td>
                @foreach ([
                    ['Employee data', $employee->profile_completion, $employee->profile_completion_filled, $employee->profile_completion_total],
                    ['HR data', $employee->profile_od_completion, $employee->profile_od_completion_filled, $employee->profile_od_completion_total],
                    ['Overall completion', $employee->overall_profile_completion, $employee->overall_profile_completion_filled, $employee->overall_profile_completion_total],
                ] as [$label, $percentage, $filled, $total])
                    @php
                        $value = min(max((float) $percentage, 0), 100);
                        $status = match (true) {
                            $value >= 100 => 'Complete',
                            $value >= 75 => 'Almost complete',
                            $value >= 40 => 'In progress',
                            default => 'Needs completion',
                        };
                    @endphp
                    <td class="dashboard-completion" data-sort-value="{{ $value }}">
                        <div class="dashboard-completion__values">
                            <strong>{{ number_format($value, 2, ',', '.') }}%</strong>
                            <span class="admin-table__secondary">{{ $filled }}/{{ $total }}</span>
                        </div>
                        <div class="dashboard-track" role="progressbar" aria-label="{{ $label }}"
                            aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $value }}">
                            <span @class(['dashboard-track__fill', 'is-complete' => $value >= 100]) style="width: {{ $value }}%"></span>
                        </div>
                        <span class="admin-table__secondary">{{ $status }}</span>
                    </td>
                @endforeach
                <td>
                    <x-admin.button data-employee-details-button
                        :data-employee-details-url="route('dashboard.employee-details', $employee->employee_id)"
                        aria-haspopup="dialog">Details</x-admin.button>
                </td>
                <td>
                    <span class="admin-status" data-tone="{{ $employee->active == 1 ? 'success' : 'danger' }}">
                        {{ $employee->active == 1 ? 'Active' : 'Blocked' }}
                    </span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9">
                    <div class="admin-empty">
                        <p class="admin-empty__title">No matching employees</p>
                        <p class="admin-empty__description">Try another name, NIP, or filter.</p>
                        @if (request()->filled('search'))
                            <x-admin.button :href="route('dashboard')">Show all employees</x-admin.button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
    @if ($employees->hasPages())
        <x-slot:pagination>{{ $employees->onEachSide(1)->links() }}</x-slot:pagination>
    @endif
</x-admin.table>
