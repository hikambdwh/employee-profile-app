<x-admin.layout title="Progress Report — {{ $source }}" subtitle="Profile completion for {{ $source }}.">

        <section class="overflow-hidden admin-panel">

            {{-- Header --}}
            <div
                class="flex flex-col gap-3 px-5 py-4 border-b border-slate-200 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Completion by {{ $dimensionLabel }}
                    </h2>
                </div>

                <a href="{{ route('progress-report.index') }}" class="admin-button">
                    ← Back to Source
                </a>
            </div>

            <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Scrollable results">
                <table class="admin-table admin-list-table">

                    <thead class="text-center border-b border-stone-200 bg-stone-50/90">
                        <tr>
                            <th scope="col">
                                No.
                            </th>

                            <th scope="col">
                                {{ $dimensionLabel }}
                            </th>

                            <th scope="col">
                                Headcount
                            </th>

                            <th scope="col">
                                Completed
                            </th>

                            <th scope="col">
                                Not Completed
                            </th>

                            <th scope="col">
                                Fields completed (%)
                            </th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y divide-stone-100">
                        @forelse ($reports as $report)
                            @php
                                $percentage = min(max((float) $report['percentage'], 0), 100);

                                $meta = match (true) {
                                    $percentage >= 100 => [
                                        'bar' => 'bg-emerald-500',
                                        'text' => 'text-emerald-600',
                                    ],

                                    $percentage >= 75 => [
                                        'bar' => 'bg-slate-500',
                                        'text' => 'text-slate-700',
                                    ],

                                    $percentage >= 40 => [
                                        'bar' => 'bg-slate-500',
                                        'text' => 'text-slate-700',
                                    ],

                                    default => [
                                        'bar' => 'bg-slate-500',
                                        'text' => 'text-slate-700',
                                    ],
                                };

                                /*
                                 * Semua source sekarang bisa drill-down sampai employee.
                                 */

                                /*
                                 * Warehouse tidak memiliki business unit /
                                 * department group.
                                 */
                                $routeGroupCode = match ($source) {
                                    'WAREHOUSE' => '__ALL__',

                                    default => $report['code'] ?? '__NULL__',
                                };

                                $baseEmployeeUrl = route('progress-report.group-employees', [
                                    'source' => $source,

                                    'groupCode' => $routeGroupCode,
                                ]);

                                $headcountUrl = $baseEmployeeUrl . '?status=all';

                                $completedUrl = $baseEmployeeUrl . '?status=completed';

                                $notCompletedUrl = $baseEmployeeUrl . '?status=not_completed';
                            @endphp

                            <tr>
                                <td class="px-4 py-3 text-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold truncate text-slate-900">
                                                {{ $report['name'] }}
                                            </p>

                                            @if ($report['code'])
                                                <p
                                                    class="mt-0.5 text-xs
                                                text-slate-400">
                                                    {{ $report['code'] }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <a href="{{ $headcountUrl }}" onclick="event.stopPropagation()"
                                        class="admin-report-link"
                                        title="View all employees">
                                        {{ number_format($report['headcount'], 0, ',', '.') }}
                                    </a>
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <a href="{{ $completedUrl }}" onclick="event.stopPropagation()"
                                        class="admin-report-link"
                                        title="View completed employees">
                                        {{ number_format($report['completed'], 0, ',', '.') }}
                                    </a>
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <a href="{{ $notCompletedUrl }}" onclick="event.stopPropagation()"
                                        class="admin-report-link"
                                        title="View employees that are not completed">
                                        {{ number_format($report['not_completed'], 0, ',', '.') }}
                                    </a>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="min-w-[164px]">
                                        <div class="flex items-center justify-between mb-2">
                                            <span
                                                class="text-sm
                                                       font-semibold
                                                       {{ $meta['text'] }}">
                                                {{ number_format($percentage, 2, ',', '.') }}%
                                            </span>

                                            <span class="text-xs text-slate-400">
                                                {{ number_format($report['completed_fields'], 0, ',', '.') }}
                                                /
                                                {{ number_format($report['total_fields'], 0, ',', '.') }}
                                                fields
                                            </span>
                                        </div>

                                        <div class="h-1 overflow-hidden rounded-full bg-stone-200">
                                            <div class="h-full rounded-full
                                                       {{ $meta['bar'] }}"
                                                style="width:
                                                    {{ $percentage }}%">
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-sm text-center text-slate-500">
                                    No data available.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($reports->isNotEmpty())
                        <tfoot class="border-t-2 border-stone-200 bg-stone-50">
                            <tr>
                                <td colspan="2" class="px-4 py-4 font-semibold text-slate-900">
                                    TOTAL
                                </td>

                                <td class="px-4 py-4 font-semibold text-center">
                                    {{ number_format($totalHeadcount, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-4 font-semibold text-center text-emerald-600">
                                    {{ number_format($totalCompletedEmployees, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <a href="{{ route('progress-report.source-not-completed', [
                                        'source' => $source,
                                    ]) }}"
                                        class="inline-flex items-center justify-center px-3 py-2 font-semibold transition rounded-lg min-w-14 bg-rose-50 text-rose-600 hover:bg-rose-100 hover:text-rose-700 focus:outline-none focus:ring-4 focus:ring-rose-100"
                                        title="View all not completed employees">
                                        {{ number_format($totalNotCompletedEmployees, 0, ',', '.') }}
                                    </a>
                                </td>

                                <td class="px-4 py-4">
                                    <div class="min-w-[164px]">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="font-semibold text-kanmo-600">
                                                {{ number_format($totalPercentage, 2, ',', '.') }}%
                                            </span>

                                            <span class="text-xs text-slate-500">
                                                Overall
                                            </span>
                                        </div>

                                        <div class="h-1 overflow-hidden rounded-full bg-stone-200">
                                            <div class="h-full rounded-full bg-slate-500"
                                                style="width:
                                                    {{ min($totalPercentage, 100) }}%">
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>
        </section>

</x-admin.layout>
