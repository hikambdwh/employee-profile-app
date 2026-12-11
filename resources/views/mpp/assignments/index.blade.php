@extends('mpp.layouts.app')
@section('title', 'Set HOD Assignment')
@section('content')
    <div><a href="{{ route('mpp.batches.show', $batch) }}" class="text-sm font-semibold text-kanmo-700">&larr; Batch
            details</a>
        <h1 class="mt-3 text-3xl font-bold">Set HOD Assignment</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $batch->name }} · HO by Division, Store by Brand. Select one or more HOD
            accounts for each group.</p>
    </div>
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach (['Total groups' => count($scopes), 'Assigned groups' => $covered, 'Available HOD accounts' => $users->count()] as $label => $count)
            <section class="kanmo-card p-5">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold">{{ $count }}</p>
            </section>
        @endforeach
    </div>
    @if ($editable && $users->isEmpty())
        <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Grant HOD access in User Management before assigning
            groups.</div>
    @endif
    <form method="POST" action="{{ route('mpp.assignments.save', $batch) }}" class="space-y-5">
        @csrf @method('PUT')
        @foreach (['HO' => 'Head Office · Division', 'STORE' => 'Store · Brand'] as $type => $heading)
            <section class="kanmo-card space-y-4 p-5">
                <h2 class="text-lg font-semibold">{{ $heading }}</h2>
<p class="text-xs text-slate-500">{{ $type === 'HO' ? 'Source: HO-MPP, column I (Division).' : 'Source: STORE DETAILS-MPP, column B (Brand) only.' }}</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="p-3">{{ $type === 'HO' ? 'Division' : 'Brand' }}</th>
                                <th class="p-3">HOD in Excel</th>
                                <th class="p-3">Positions</th>
                                <th class="p-3">Assigned HOD accounts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse(collect($scopes)->filter(fn ($s) => $s['type'] === $type) as $key => $scope)
                                @php($i = array_search($key, array_keys($scopes), true))
                                @php($selected = collect(old("assignments.{$i}.user_ids", $assignments->get($key, collect())->pluck('user_id')->all()))->map(fn($id) => (string) $id))
                                <tr class="align-top">
                                    <td class="p-3 font-semibold">
                                        {{ $scope['name'] !== '' ? $scope['name'] : 'Missing scope' }}</td>
                                    <td class="p-3">
                                        {{ $sourceHods->get($key, collect())->pluck('hod_name')->unique()->join(', ') ?: '—' }}
                                    </td>
                                    <td class="p-3">{{ $scope['total'] }}</td>
                                    <td class="min-w-64 p-3">
                                        @if ($scope['name'] === '')
                                            <p class="text-rose-700">Missing source value. Publication is blocked.</p>
                                        @elseif($editable)
                                            <input type="hidden" name="assignments[{{ $i }}][scope_type]"
                                                value="{{ $type }}">
                                            <input type="hidden" name="assignments[{{ $i }}][scope_name]"
                                                value="{{ $scope['name'] }}">
                                            <div
                                                class="max-h-40 space-y-2 overflow-y-auto rounded-lg border border-stone-200 p-2">
                                                @foreach ($users as $user)
                                                    <label class="flex items-start gap-2"><input type="checkbox"
                                                            name="assignments[{{ $i }}][user_ids][]"
                                                            value="{{ $user->id }}"
                                                            @checked($selected->containsStrict((string) $user->id))><span>{{ $user->name }}
                                                            <small>({{ $user->employee_id ?? 'No NIP' }})</small></span></label>
                                                @endforeach
                                            </div>
                                        @else
                                            {{ $assignments->get($key, collect())->map(fn($a) => $a->user?->name)->filter()->join(', ') ?: 'Not assigned' }}
                                        @endif
                                    </td>
                                </tr>
                            @empty<tr>
                                    <td colspan="5" class="p-6 text-center text-slate-500">No groups in this category.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
        @if ($editable)
            <button type="submit" class="kanmo-btn-primary">Save HOD Assignments</button>
        @endif
    </form>
    <section class="kanmo-card space-y-4 p-6">
        <h2 class="text-lg font-semibold">Publish batch</h2>
        @if ($batch->published_at)
            <p class="text-sm text-emerald-700">Published. Assignments and baseline are locked.</p>
        @elseif($ready)
            <p class="text-sm text-slate-600">All groups have at least one HOD. Save any changed selections before
                publishing. Shared HOD access does not duplicate positions.</p>
            <form method="POST" action="{{ route('mpp.batches.publish', $batch) }}" class="space-y-4">@csrf
                <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="acknowledge" value="1"
                        required><span>I confirm the imported data and saved HOD assignments. Create the baseline and open
                        HOD Update.</span></label>
                <button class="kanmo-btn-primary" type="submit">Publish Batch</button>
            </form>
        @else<p class="text-sm text-slate-600">Save at least one HOD for every HO division and Store brand to enable
                publication.</p>
        @endif
    </section>
@endsection
