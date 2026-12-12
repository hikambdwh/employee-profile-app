<section class="mpp-register">
    <header><h2>Position register</h2><p>Y · Planned &nbsp; N · Not planned &nbsp; — · Unspecified</p></header>
    <div class="mpp-sheet" role="region" aria-label="Planning positions by quarter" tabindex="0">
        <table>
            <thead>
                <tr><th rowspan="2" scope="col" class="mpp-fixed">Employee / NIP</th><th rowspan="2" scope="col">Position / group</th>
                    @foreach(range(1,4) as $quarter)<th colspan="3" scope="colgroup" class="mpp-quarter">Quarter {{ $quarter }}</th>@endforeach
                    @if($editable)<th rowspan="2" scope="col">Action</th>@endif
                </tr>
                <tr>@foreach(\App\Models\Mpp\Position::MONTHS as $month)<th scope="col" @class(['mpp-quarter' => $loop->index % 3 === 0])>{{ ucfirst(substr($month,0,3)) }}</th>@endforeach</tr>
            </thead>
            <tbody>
            @forelse($positions as $p)
                @php($identity = $p->is_vacant ? ($p->job_code ?: ($p->store_code ?: 'Position #'.$p->id)) : $p->employee_id)
                <tr>
                    <th class="mpp-fixed" scope="row">{{ $p->employee_name }}<small>{{ $identity ?? 'No NIP' }}@if($p->is_vacant && ($p->job_code || $p->store_code)) · #{{ $p->id }}@endif</small></th>
                    <td><details><summary>{{ $p->job_title ?: ($p->job_code ?: ($p->store_code ?: 'Position details')) }}</summary>
                        <dl><dt>Division</dt><dd>{{ $p->division ?? '—' }}</dd><dt>Brand</dt><dd>{{ $p->brand ?? '—' }}</dd><dt>HOD in Excel</dt><dd>{{ $p->hod_name ?? '—' }}</dd></dl></details>
                        <small>{{ $p->job_code ?? $p->store_code }} · {{ $p->position_type }} · {{ $p->position_type === 'HO' ? $p->division : $p->brand }}</small>
                    </td>
                    @foreach(\App\Models\Mpp\Position::MONTHS as $month)
                        <td @class(['mpp-month', 'mpp-quarter' => $loop->index % 3 === 0])><span data-value="{{ $p->{$month} === null ? '' : (int)$p->{$month} }}">{{ $p->{$month} === null ? '—' : ($p->{$month} ? 'Y' : 'N') }}</span></td>
                    @endforeach
                    @if($editable)<td>
                        @if($openKeys->containsStrict(\App\Services\Mpp\ScopeSubmissionService::key($p->position_type, $p->position_type === 'HO' ? $p->division : (string)$p->brand)))
                            <a href="{{ route('mpp.hod.positions.edit', [$batch, $p] + request()->only(['assignment', 'type', 'division', 'page'])) }}" aria-label="Manage {{ $p->employee_name }} {{ $identity }} · position {{ $p->id }}">Manage</a>
                        @else Locked @endif
                    </td>@endif
                </tr>
            @empty<tr><td colspan="{{ $editable ? 15 : 14 }}">No matching positions.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $positions->links() }}
</section>
