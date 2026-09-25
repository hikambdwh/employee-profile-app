<x-layout :title="$title">
    <x-app-shell title="Progress Report" subtitle="Monitor field-level employee profile completion by source.">
        {{-- Table --}}
        <section class="overflow-hidden minimal-card">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">
                    Completion by Source
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[950px]
                           table-auto text-left">
                    <thead class="text-center border-b border-stone-200 bg-stone-50/90">
                        <tr>
                            <th
                                class="w-16 px-4 py-3 text-xs font-bold text-center text-slate-500">
                                No.
                            </th>

                            <th
                                class="min-w-[180px] px-4 py-3
                                       text-xs font-bold
                                       text-slate-500">
                                Source
                            </th>

                            <th
                                class="min-w-[140px] px-4 py-3
                                       text-xs font-bold
                                       text-slate-500">
                                Headcount
                            </th>

                            <th
                                class="min-w-[160px] px-4 py-3
                                       text-xs font-bold
                                       text-slate-500">
                                Completed
                            </th>

                            <th
                                class="min-w-[170px] px-4 py-3
                                       text-xs font-bold
                                       text-slate-500">
                                Not Completed
                            </th>

                            <th
                                class="min-w-[320px] px-4 py-3
                                       text-xs font-bold
                                       text-slate-500">
                                Percentage
                            </th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y divide-stone-100">
                        @forelse ($progressReports as $report)
                            @php
                                $percentage = min(max((float) $report['percentage'], 0), 100);

                                $progressMeta = match (true) {
                                    $percentage >= 100 => [
                                        'bar' => 'bg-emerald-500',
                                        'text' => 'text-emerald-600',
                                        'label' => 'Complete',
                                    ],

                                    $percentage >= 75 => [
                                        'bar' => 'bg-kanmo-500',
                                        'text' => 'text-kanmo-600',
                                        'label' => 'Almost complete',
                                    ],

                                    $percentage >= 40 => [
                                        'bar' => 'bg-amber-500',
                                        'text' => 'text-amber-600',
                                        'label' => 'In progress',
                                    ],

                                    default => [
                                        'bar' => 'bg-rose-500',
                                        'text' => 'text-rose-600',
                                        'label' => 'Needs completion',
                                    ],
                                };
                            @endphp

                            <tr onclick="window.location.href='{{ route('progress-report.source', ['source' => $report['source']]) }}'"
                                onkeydown="
                            if (event.key === 'Enter' || event.key === ' ') {
                                window.location.href='{{ route('progress-report.source', [
                                    'source' => $report['source'],
                                ]) }}';
                            }"
                                tabindex="0" role="link"
                                class="transition-colors cursor-pointer hover:bg-slate-200 focus:bg-kanmo-50/60 focus:outline-none">
                                <td class="px-4 py-3 text-center">
                                    <span class="items-center px-2 text-xs font-bold text-slate-600">
                                        {{ $loop->iteration }}
                                    </span>
                                </td>

                                <td class="px-2 py-1">
                                    <span
                                        class="text-sm font-semibold text-slate-900">
                                        {{ $report['source'] }}
                                    </span>
                                </td>

                                <td class="px-2 py-1 text-center">
                                    <span
                                        class="text-sm font-semibold text-slate-700">
                                        {{ number_format($report['headcount'], 0, ',', '.') }}
                                    </span>
                                </td>

                                <td class="px-2 py-1 text-center">
                                    <span
                                        class="text-sm font-bold text-emerald-600">
                                        {{ number_format($report['completed'], 0, ',', '.') }}
                                    </span>
                                </td>

                                <td class="px-2 py-1 text-center">
                                    <span
                                        class="text-sm font-bold text-rose-600">
                                        {{ number_format($report['not_completed'], 0, ',', '.') }}
                                    </span>
                                </td>

                                <td class="px-2 py-1">
                                    <div class="min-w-[280px]">
                                        <div
                                            class="flex items-center justify-between gap-4 mb-2">
                                            <span
                                                class="text-sm
                                                       font-extrabold
                                                       {{ $progressMeta['text'] }}">
                                                {{ number_format($percentage, 2, ',', '.') }}%
                                            </span>

                                            <span
                                                class="text-xs
                                                       font-semibold
                                                       {{ $progressMeta['text'] }}">
                                                {{ $progressMeta['label'] }}
                                            </span>
                                        </div>

                                        <div class="h-2 overflow-hidden rounded-full bg-stone-200"
                                            role="progressbar" aria-valuemin="0" aria-valuemax="100"
                                            aria-valuenow="{{ $percentage }}">
                                            <div class="h-full rounded-full
                                                       {{ $progressMeta['bar'] }}"
                                                style="width: {{ $percentage }}%"></div>
                                        </div>

                                        <div
                                            class="mt-2 flex
                                                   justify-between
                                                   text-[11px]
                                                   text-slate-400">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="px-6 py-16 text-sm text-center text-slate-500">
                                    Source data is not available.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($progressReports->isNotEmpty())
                        <tfoot class="border-t-2 border-stone-200 bg-stone-50">
                            <tr>
                                <td colspan="2"
                                    class="px-4 py-4 text-sm font-extrabold text-slate-900">
                                    TOTAL
                                </td>

                                <td
                                    class="px-4 py-4 text-sm font-extrabold text-center text-slate-900">
                                    {{ number_format($totalHeadcount, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-4 text-sm font-extrabold text-center text-emerald-600">
                                    {{ number_format($totalCompletedEmployees, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-4 text-sm font-extrabold text-center text-rose-600">
                                    {{ number_format($totalNotCompletedEmployees, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-4">
                                    <div class="min-w-[280px]">
                                        <div
                                            class="flex items-center justify-between mb-2">
                                            <span
                                                class="text-base font-extrabold text-kanmo-600">
                                                {{ number_format($totalPercentage, 2, ',', '.') }}%
                                            </span>

                                            <span
                                                class="text-xs text-slate-500">
                                                Overall
                                            </span>
                                        </div>

                                        <div
                                            class="h-2 overflow-hidden rounded-full bg-stone-200">
                                            <div class="h-full rounded-full bg-kanmo-500"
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

        {{-- ============================================================
     PROGRESS BY PIC
============================================================ --}}
        <section class="mt-10 overflow-hidden minimal-card">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">
                    Completion by PIC
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Monitor profile completion berdasarkan PIC HR/OD
                    yang bertanggung jawab.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px]
                   table-auto text-left">
                    <thead class="text-center border-b border-stone-200 bg-stone-50/90">
                        <tr>
                            <th class="w-16 px-4 py-3 text-xs font-bold text-slate-500">
                                No.
                            </th>

                            <th
                                class="min-w-[280px] px-4 py-3
                               text-left text-xs font-bold
                               text-slate-500">
                                PIC
                            </th>

                            <th
                                class="min-w-[130px] px-4 py-3
                               text-xs font-bold text-slate-500">
                                Headcount
                            </th>

                            <th
                                class="min-w-[130px] px-4 py-3
                               text-xs font-bold text-slate-500">
                                Completed
                            </th>

                            <th
                                class="min-w-[150px] px-4 py-3
                               text-xs font-bold text-slate-500">
                                Not Completed
                            </th>

                            <th
                                class="min-w-[320px] px-4 py-3
                               text-xs font-bold text-slate-500">
                                Percentage
                            </th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y divide-stone-100">
                        @forelse ($picProgressReports as $report)
                            @php
                                $percentage = min(max((float) $report['percentage'], 0), 100);

                                $progressMeta = match (true) {
                                    $percentage >= 100 => [
                                        'bar' => 'bg-emerald-500',
                                        'text' => 'text-emerald-600',
                                        'label' => 'Complete',
                                    ],

                                    $percentage >= 75 => [
                                        'bar' => 'bg-kanmo-500',
                                        'text' => 'text-kanmo-600',
                                        'label' => 'Almost complete',
                                    ],

                                    $percentage >= 40 => [
                                        'bar' => 'bg-amber-500',
                                        'text' => 'text-amber-600',
                                        'label' => 'In progress',
                                    ],

                                    default => [
                                        'bar' => 'bg-rose-500',
                                        'text' => 'text-rose-600',
                                        'label' => 'Needs completion',
                                    ],
                                };

                                $picName = $report['name'] ?: 'BELUM ADA PIC';

                                $picInitial = $report['nip'] ? strtoupper(substr(trim($picName), 0, 1)) : '?';
                            @endphp

                            <tr class="transition-colors hover:bg-kanmo-50/40">
                                {{-- No --}}
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="text-xs font-bold text-slate-600">
                                        {{ $loop->iteration }}
                                    </span>
                                </td>

                                {{-- PIC --}}
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex items-center justify-center w-10 h-10 text-sm font-extrabold shrink-0 rounded-xl bg-kanmo-50 text-kanmo-600 ring-1 ring-inset ring-kanmo-100">
                                            {{ $picInitial }}
                                        </div>

                                        <div class="min-w-0">
                                            <p
                                                class="text-sm font-semibold truncate text-slate-900">
                                                {{ $picName }}
                                            </p>

                                            @if ($report['nip'])
                                                <div
                                                    class="flex items-center gap-2 mt-1">
                                                    <span
                                                        class="text-xs text-slate-400">
                                                        NIP
                                                    </span>

                                                    <span
                                                        class="rounded-md
                                                       bg-stone-100
                                                       px-2 py-0.5
                                                       font-mono text-xs
                                                       font-semibold
                                                       text-slate-600">
                                                        {{ $report['nip'] }}
                                                    </span>
                                                </div>
                                            @else
                                                <p
                                                    class="mt-1 text-xs font-semibold text-rose-500">
                                                    Employee belum memiliki PIC
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Headcount --}}
                                <td
                                    class="px-4 py-3 text-sm font-semibold text-center text-slate-700">
                                    {{ number_format($report['headcount'], 0, ',', '.') }}
                                </td>

                                {{-- Completed --}}
                                <td
                                    class="px-4 py-3 text-sm font-bold text-center text-emerald-600">
                                    {{ number_format($report['completed'], 0, ',', '.') }}
                                </td>

                                {{-- Not completed --}}
                                <td
                                    class="px-4 py-3 text-sm font-bold text-center text-rose-600">
                                    {{ number_format($report['not_completed'], 0, ',', '.') }}
                                </td>

                                {{-- Percentage --}}
                                <td class="px-4 py-3">
                                    <div class="min-w-[280px]">
                                        <div
                                            class="flex items-center justify-between gap-4 mb-2">
                                            <span
                                                class="text-sm font-extrabold
                                               {{ $progressMeta['text'] }}">
                                                {{ number_format($percentage, 2, ',', '.') }}%
                                            </span>

                                            <span
                                                class="text-xs font-semibold
                                               {{ $progressMeta['text'] }}">
                                                {{ $progressMeta['label'] }}
                                            </span>
                                        </div>

                                        <div class="h-2 overflow-hidden rounded-full bg-stone-200"
                                            role="progressbar" aria-valuemin="0" aria-valuemax="100"
                                            aria-valuenow="{{ $percentage }}">
                                            <div class="h-full rounded-full
                                               {{ $progressMeta['bar'] }}"
                                                style="width:
                                            {{ $percentage }}%">
                                            </div>
                                        </div>

                                        <div
                                            class="mt-2 flex
                                           items-center
                                           justify-between
                                           text-[11px]
                                           text-slate-400">
                                            <span>
                                                Field completion
                                            </span>

                                            <span>
                                                {{ number_format($report['completed_fields'], 0, ',', '.') }}
                                                /
                                                {{ number_format($report['total_fields'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="6"
                                    class="px-6 py-16 text-sm text-center text-slate-500">
                                    PIC data is not available.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($picProgressReports->isNotEmpty())
                        <tfoot
                            class="border-t-2 border-stone-200 bg-stone-50">
                            <tr>
                                <td colspan="2"
                                    class="px-4 py-4 text-sm font-extrabold text-slate-900">
                                    TOTAL
                                </td>

                                <td
                                    class="px-4 py-4 text-sm font-extrabold text-center text-slate-900">
                                    {{ number_format($totalPicHeadcount, 0, ',', '.') }}
                                </td>

                                <td
                                    class="px-4 py-4 text-sm font-extrabold text-center text-emerald-600">
                                    {{ number_format($totalPicCompletedEmployees, 0, ',', '.') }}
                                </td>

                                <td
                                    class="px-4 py-4 text-sm font-extrabold text-center text-rose-600">
                                    {{ number_format($totalPicNotCompletedEmployees, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-4">
                                    <div class="min-w-[280px]">
                                        <div
                                            class="flex items-center justify-between mb-2">
                                            <span
                                                class="text-base font-extrabold text-kanmo-600">
                                                {{ number_format($totalPicPercentage, 2, ',', '.') }}%
                                            </span>

                                            <span
                                                class="text-xs text-slate-500">
                                                Overall
                                            </span>
                                        </div>

                                        <div
                                            class="h-2 overflow-hidden rounded-full bg-stone-200">
                                            <div class="h-full rounded-full bg-kanmo-500"
                                                style="width:
                                            {{ min($totalPicPercentage, 100) }}%">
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
    </x-app-shell>
</x-layout>
