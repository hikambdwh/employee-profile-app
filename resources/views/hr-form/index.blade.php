<x-admin.layout title="Fill Employee Profile"
        subtitle="Complete HR fields for active employees who already have an assigned PIC.">

        @if (session('success'))
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm text-emerald-800"
                role="status">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <div>
                    <p class="font-bold">Data saved successfully</p>
                    <p class="mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <section class="mb-5 overflow-hidden admin-panel">
            <div
                class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Employee Filter</h2>
                </div>

                <a href="{{ route('hr-form.index') }}" data-reset-employee-filter
                    class="{{ $selectedPic === '' && $search === '' ? 'hidden' : '' }} admin-reset-filter">
                    Reset Filter
                </a>
            </div>

            <form method="GET" action="{{ route('hr-form.index') }}"
                class="grid gap-4 p-5 md:grid-cols-[minmax(0,1fr)_260px] md:items-end" data-live-employee-filter>
                <div class="w-full">
                    <label for="employee-search" class="mb-2 block text-sm font-bold text-slate-700">
                        Search Employee
                    </label>

                    <div class="relative">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-4.35-4.35m2.1-5.4a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" />
                            </svg>
                        </span>

                        <input id="employee-search" name="search" type="search" value="{{ $search }}"
                            placeholder="Search by name or Employee ID" autocomplete="off" data-employee-search
                            class="admin-input admin-search-with-icon">
                    </div>
                </div>

                <div class="w-full">
                    <label for="pic" class="mb-2 block text-sm font-bold text-slate-700">
                        PIC
                    </label>

                    <select id="pic" name="pic" data-pic-filter
                        class="admin-select">
                        <option value="">All PICs</option>

                        @foreach ($pics as $pic)
                            <option value="{{ $pic->id }}" @selected((string) $selectedPic === (string) $pic->id)>
                                {{ $pic->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="hidden border-t border-slate-100 px-5 py-3 text-xs font-semibold text-slate-500"
                data-live-search-status aria-live="polite"></div>
        </section>

        <div data-employee-results>
            <section class="overflow-hidden admin-panel">
                <div
                    class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Employees Requiring Completion</h2>
                        <p class="sr-only">Active employees with incomplete HR fields</p>
                    </div>
                    <span class="admin-table__secondary"><span data-employee-total>{{ number_format($employees->total(), 0, ',', '.') }}</span>
                        records</span>
                </div>

                <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Scrollable results">
                    <table class="admin-table admin-list-table">
                        <thead class="border-b border-slate-200 bg-slate-50/90">
                            <tr>
                                <th scope="col" class="text-center">
                                    No.</th>
                                <th scope="col">
                                    Employee</th>
                                <th scope="col">
                                    PIC</th>
                                <th scope="col">
                                    Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($employees as $employee)
                                @php
                                    $employeeName = $employee->display_name ?: 'Name not available';

                                    $picName = $employee->pic_name ?: 'PIC not available';

                                @endphp

                                <tr class="transition-colors hover:bg-slate-50">
                                    <td class="px-5 py-3 text-center">
                                        {{ $employees->firstItem() + $loop->index }}
                                    </td>

                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">

                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-slate-900"
                                                    title="{{ $employeeName }}">{{ $employeeName }}</p>
                                                <p class="mt-1 font-mono text-xs text-slate-500">Employee ID
                                                    {{ $employee->employee_id }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">

                                            <div>
                                                <p class="text-sm font-semibold text-slate-700">{{ $picName }}</p>

                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('hr-form.edit', [
                                            'employeeId' => $employee->employee_id,
                                            'pic' => $selectedPic,
                                            'search' => $search,
                                        ]) }}"
                                            class="admin-button">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M16.862 3.487a2.25 2.25 0 113.182 3.182L8.25 18.463 3.75 19.5l1.037-4.5L16.862 3.487z" />
                                            </svg>
                                            Edit
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-16 text-center">
                                        <div
                                            class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M5 13l4 4L19 7" />
                                            </svg>
                                        </div>
                                        <h3 class="mt-4 text-sm font-bold text-slate-900">All HR data is complete</h3>
                                        <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500">No active
                                            employees with an assigned PIC and incomplete HR fields were found.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($employees->hasPages())
                    <div class="border-t border-slate-200 bg-slate-50/70 px-5 py-4" data-employee-pagination>
                        {{ $employees->onEachSide(1)->links() }}
                    </div>
                @endif
            </section>
        </div>

</x-admin.layout>
