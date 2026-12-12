@extends('mpp.layouts.app')
@section('title', 'HOD Workspace')
@section('register-heading')
    <div>
        <h1 class="mt-1 text-3xl font-bold">HOD Workspace</h1>
        <p class="mt-2 text-sm text-slate-600">Only published batches assigned to your HO divisions or Store brands are
            shown.</p>
    </div>
@endsection
@section('content')
    <div class="mpp-register overflow-x-auto" tabindex="0" role="region" aria-label="Assigned planning batches">
        <table class="w-full text-left">
            <thead><tr>@foreach(['Planning batch', 'HO divisions', 'Store brands', 'Positions', ''] as $column)<th scope="col" class="p-3">{{ $column }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($batches as $batch)
                <tr class="border-b"><th scope="row" class="p-3">{{ $batch->name }}<small class="block">{{ $batch->year }}</small></th>
                    <td class="p-3">{{ $batch->assignments->where('scope_type', 'HO')->pluck('division')->join(', ') ?: '—' }}</td>
                    <td class="p-3">{{ $batch->assignments->where('scope_type', 'STORE')->pluck('division')->join(', ') ?: '—' }}</td>
                    <td class="p-3">{{ $batch->visible_position_count }}</td>
                    <td class="p-3"><a class="underline" href="{{ route('mpp.hod.batches.show', $batch) }}">View my assigned positions</a></td>
                </tr>
            @empty<tr><td class="p-3" colspan="5">No published MPP batches are assigned to you yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $batches->withQueryString()->links() }}
@endsection
