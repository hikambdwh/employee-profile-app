@extends('mpp.layouts.app')
@section('title', 'Import validation')
@section('content')
    <div>
        <a class="text-sm font-semibold text-kanmo-700" href="{{ route('mpp.batches.show', $batch) }}">&larr; Batch
            details</a>
        <h1 class="mt-3 text-3xl font-bold">Import validation</h1>
        <p class="mt-2 break-all text-sm text-slate-600">{{ $upload->original_filename }} · {{ $upload->status }}</p>
    </div>
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800">{{ $errors->first() }}</div>
    @endif
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (['Rows reviewed' => $upload->total_rows, 'Valid rows' => $upload->success_rows, 'Invalid rows' => $upload->failed_rows] as $label => $count)
            <section class="kanmo-card p-5">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold">{{ $count }}</p>
            </section>
        @endforeach
    </div>
    @if (!empty($summary['stats']))
        <section class="kanmo-card overflow-x-auto p-5">
            <h2 class="mb-4 font-semibold">Position summary</h2>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Sheet</th>
                        <th>Positions</th>
                        <th>Vacant</th>
                        <th>December HC (Y)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary['stats'] as $type => $stats)
                        <tr class="border-t border-stone-200">
                            <td class="py-3">{{ $type }}</td>
                            <td>{{ $stats['positions'] }}</td>
                            <td>{{ $stats['vacant'] }}</td>
                            <td>{{ $stats['december'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
    @if (!empty($summary['errors']))
        <section class="kanmo-card p-5">
            <h2 class="font-semibold text-rose-700">Validation errors — import blocked</h2>
            <ul class="mt-3 max-h-72 list-disc space-y-1 overflow-y-auto pl-5 text-sm">
                @foreach ($summary['errors'] as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-500">Up to 200 errors shown. Correct the template and upload again.</p>
        </section>
    @endif
    @if (!empty($summary['warnings']))
        <section class="kanmo-card p-5">
            <h2 class="font-semibold text-amber-800">Review warnings ({{ $summary['warning_count'] }})</h2>
            <ul class="mt-3 max-h-72 list-disc space-y-1 overflow-y-auto pl-5 text-sm">
                @foreach ($summary['warnings'] as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-500">Up to 200 warnings shown. Review the source before confirming.</p>
        </section>
    @endif
    @if (!empty($summary['preview']))
        <section class="kanmo-card overflow-x-auto p-5">
            <h2 class="mb-4 font-semibold">Preview · first 10 valid rows</h2>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Row</th>
                        <th>Job / Store</th>
                        <th>Employee</th>
                        <th>Division</th>
                        <th>HOD</th>
                        <th>Dec</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary['preview'] as $row)
                        <tr class="border-t border-stone-100">
                            <td class="py-2">{{ $row['position_type'] }}</td>
                            <td>{{ $row['source_row'] }}</td>
                            <td>{{ $row['job_code'] ?? $row['store_code'] }}</td>
                            <td>{{ $row['employee_name'] }}</td>
                            <td>{{ $row['division'] }}</td>
                            <td>{{ $row['hod_name'] ?? '—' }}</td>
                            <td>{{ $row['december'] === null ? '—' : ($row['december'] ? 'Y' : 'N') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
    @if (
        $upload->status === 'VALIDATED' &&
            !$batch->published_at && !$batch->closed_at &&
            !$batch->positions()->exists() &&
            in_array($batch->status, ['DRAFT', 'HROD_PREPARATION'], true))
        <form method="POST" action="{{ route('mpp.imports.confirm', [$batch, $upload]) }}"
            class="kanmo-card space-y-4 p-5">
            @csrf
            <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="acknowledge" value="1" required
                    class="mt-1"><span>I have reviewed the preview and warnings and confirm the import. Positions will not
                    be published to HOD yet.</span></label>
            <button class="kanmo-btn-primary" type="submit">Confirm import</button>
        </form>
    @endif
@endsection
