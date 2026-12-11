<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-stone-200 text-xs uppercase text-slate-500">
            <tr>
                <th scope="col" class="p-3">Batch</th>
                <th scope="col" class="p-3">Year</th>
                <th scope="col" class="p-3">Status</th>
                <th scope="col" class="p-3">Deadline</th>
                <th scope="col" class="p-3">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse($batches as $batch)
                <tr>
                    <td class="p-3 font-medium">{{ $batch->name }}</td>
                    <td class="p-3">{{ $batch->year }}</td>
                    <td class="p-3">{{ str_replace('_', ' ', $batch->status) }}</td>
                    <td class="p-3">{{ $batch->due_date?->format('d M Y') ?? '—' }}</td>
                    <td class="p-3"><a class="font-semibold text-kanmo-700"
                            href="{{ route('mpp.batches.show', $batch) }}">Details</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-8 text-center text-slate-500">No batches yet. Open a batch to get
                        started.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
