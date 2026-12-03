@php
    $activeCompanies = \Illuminate\Support\Arr::wrap(request('companies', []));

    $activeSources = \Illuminate\Support\Arr::wrap(request('sources', []));

    $hasActiveFilters = request()->filled('search') || !empty($activeCompanies) || !empty($activeSources);
    $activeDivisions = \Illuminate\Support\Arr::wrap(request('divisions', []));

    $activeDepartments = \Illuminate\Support\Arr::wrap(request('departments', []));

    $hasActiveFilters =
        request()->filled('search') ||
        !empty($activeCompanies) ||
        !empty($activeSources) ||
        !empty($activeDivisions) ||
        !empty($activeDepartments);
@endphp

@if ($hasActiveFilters)
    <div class="border-b border-kanmo-100
               bg-kanmo-50/70 px-5 py-3
               lg:px-6">
        <div
            class="flex flex-col gap-3
                   lg:flex-row lg:items-center
                   lg:justify-between">
            {{-- Selected filters --}}
            <div class="min-w-0">

                <div class="flex flex-wrap items-center gap-2">

                    {{-- SEARCH --}}
                    @if (request()->filled('search'))
                        <span
                            class="inline-flex items-center gap-1.5
                                   rounded-full bg-white
                                   px-3 py-1
                                   text-xs font-semibold
                                   text-slate-700
                                   ring-1 ring-inset
                                   ring-kanmo-200">
                            <span class="text-slate-400">
                                Search:
                            </span>

                            <span>
                                {{ request('search') }}
                            </span>
                        </span>
                    @endif

                    {{-- COMPANY --}}
                    @foreach ($activeCompanies as $company)
                        @if (trim((string) $company) !== '')
                            <span
                                class="inline-flex items-center gap-1.5
                                       rounded-full bg-kanmo-100
                                       px-3 py-1
                                       text-xs font-bold
                                       text-kanmo-700
                                       ring-1 ring-inset
                                       ring-kanmo-600/15">
                                <span>
                                    {{ $company }}
                                </span>
                            </span>
                        @endif
                    @endforeach

                    {{-- SOURCE --}}
                    @foreach ($activeSources as $source)
                        @if (trim((string) $source) !== '')
                            <span
                                class="inline-flex items-center gap-1.5
                                       rounded-full bg-orange-50
                                       px-3 py-1
                                       text-xs font-bold
                                       text-orange-700
                                       ring-1 ring-inset
                                       ring-orange-200">
                                <span>
                                    {{ $source }}
                                </span>
                            </span>
                        @endif
                    @endforeach

                </div>
            </div>

            {{-- RESULT COUNT --}}
            <div class="shrink-0">
                <p class="text-xs font-semibold
                           text-kanmo-600">
                    {{ number_format($employees->total(), 0, ',', '.') }}
                    results found
                </p>
            </div>
        </div>
    </div>
@endif

<div class="admin-table-scroll" tabindex="0" role="region" aria-label="Scrollable results">
    <table class="admin-table admin-list-table admin-table--employees">
        <thead class="border-b text-center border-stone-200 bg-stone-50/90">
            <tr>
                <th scope="col" class="text-center">
                    No.
                </th>

                <th scope="col" class="text-center">
                    <input type="checkbox" id="select-all-employees"
                        class="h-5 w-5 borer-2 cursor-pointer rounded border-stone-300
                               text-kanmo-600 focus:ring-kanmo-500"
                        aria-label="Select all employee on this page">
                </th>

                <th scope="col">
                    Employee
                </th>
                <th scope="col">
                    Company
                </th>

                <th scope="col">
                    Source
                </th>
                <th scope="col">
                    Division
                </th>

                <th scope="col">
                    Department
                </th>

            </tr>
        </thead>

        <tbody class="divide-y divide-stone-100 bg-white">
            @forelse ($employees as $employee)
                @php
                    $employeeName = $employee->display_name ?: 'Tanpa Nama';

                @endphp

                <tr class="group transition-colors
                           hover:bg-slate-50" data-employee-row>
                    <td class="px-4 py-2 text-center">
                        {{ $employees->firstItem() + $loop->index }}
                    </td>

                    <td class="px-4 py-2 text-center">
                        <input type="checkbox" value="{{ $employee->id }}" data-employee-id="{{ $employee->id }}"
                            class="employee-checkbox h-5 w-5
                                   rounded border-stone-300
                                   text-kanmo-600
                                   focus:ring-kanmo-500 cursor-pointer border-2"
                            aria-label="Select {{ $employeeName }}">
                    </td>

                    <td class="px-4 py-2">
                        <div class="flex items-center gap-3">

                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold
                                           text-slate-900"
                                    title="{{ $employeeName }}">
                                    {{ $employeeName }}
                                </p>

                                <div class="mt-1 flex items-center gap-2">
                                    <span class="text-xs text-slate-400">
                                        NIP
                                    </span>

                                    <span class="admin-table__secondary">{{ $employee->employee_id }}</span>
                                </div>
                            </div>
                        </div>
                    </td>

                    <td class="px-4 py-2">
                        @if ($employee->company)
                        <div>
                                <p class="text-sm font-semibold
                       text-slate-700 text-center">
                                    {{ $employee->company }}
                                </p>
                            </div>
                        @else
                            <span
                                class="inline-flex rounded-full
                                       bg-stone-100 px-3 py-1
                                       text-xs font-semibold text-slate-500">
                                No Company
                            </span>
                        @endif
                    </td>

                    <td class="px-4 py-2 text-center">
                        @if ($employee->sourceData?->source)
                        <div>
                                <p class="text-sm font-semibold
                       text-slate-700 text-center">
                                    {{ $employee->sourceData?->source }}
                                </p>
                            </div>
                        @else
                            <span
                                class="inline-flex rounded-full
                                       bg-stone-100 px-3 py-1
                                       text-xs font-semibold text-slate-500">
                                No Source
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-2">
                        @if ($employee->division_name)
                            <div>
                                <p class="text-sm font-semibold
                       text-slate-700 text-center">
                                    {{ $employee->division_name }}
                                </p>
                            </div>
                        @else
                            <span class="text-xs font-medium
                   text-slate-400">
                                No Division
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-2">
                        @if ($employee->department_name)
                            <div>
                                <p class="text-sm font-semibold
                       text-slate-700 text-center">
                                    {{ $employee->department_name }}
                                </p>
                            </div>
                        @else
                            <span class="text-xs font-medium
                   text-slate-400">
                                No Department
                            </span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
                        <div
                            class="mx-auto flex h-14 w-14
                                   items-center justify-center
                                   rounded-2xl bg-kanmo-50
                                   text-kanmo-500 ring-1 ring-kanmo-100">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 15.75 21 21m-3-11.25
                                       a8.25 8.25 0 1 1-16.5 0
                                       8.25 8.25 0 0 1 16.5 0Z" />
                            </svg>
                        </div>

                        <h3 class="mt-4 text-sm font-bold text-slate-900">
                            Employee tidak ditemukan
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Tidak ada employee tanpa PIC yang sesuai
                            dengan pencarian atau filter.
                        </p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($employees->hasPages())
    <div class="border-t border-stone-200 bg-stone-50/70
               px-5 py-4 lg:px-6">
        {{ $employees->onEachSide(1)->links() }}
    </div>
@endif
