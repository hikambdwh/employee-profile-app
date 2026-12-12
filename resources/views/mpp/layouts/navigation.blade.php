<a class="mpp-brand" aria-label="Kanmo Group Manpower Planning" href="{{ route('mpp.dashboard') }}"><img src="{{ asset('img/kanmo-logo.jpeg') }}" alt="" width="32" height="32"><span><strong>Kanmo Group</strong><small>Manpower Planning</small></span></a>
<nav aria-label="MPP navigation" class="mpp-nav">
    @php
        $links = [];
        if ($hrod) {
            $links[] = ['home', 'Dashboard', route('mpp.dashboard'), request()->routeIs('mpp.dashboard')];
            $links[] = ['check', 'Batch Management', route('mpp.batches.index'), request()->routeIs('mpp.batches.*','mpp.imports.*','mpp.positions.*','mpp.assignments.*')];
            $links[] = ['users', 'User Management', route('mpp.users.index'), request()->routeIs('mpp.users.*')];
        }
        if ($hod) {
            $links[] = ['home', 'HOD Workspace', route('mpp.hod.index'), request()->routeIs('mpp.hod.index')];
            if ($contextBatch && request()->routeIs('mpp.hod.*')) {
                foreach (['positions' => ['users','My positions'], 'submission' => ['check','Division/brand submission'], 'activity' => ['history','Activity history']] as $section => [$icon,$label]) {
                    $links[] = [$icon, $label, route('mpp.hod.batches.show', [$contextBatch, 'section' => $section]), request('section','positions') === $section];
                }
            }
        }
        $links[] = ['portal', 'Application Portal', route('home'), false];
    @endphp
    @foreach($links as [$icon,$label,$url,$current])
        <a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}" @if($current) aria-current="page" @endif><svg class="mpp-icon" aria-hidden="true"><use href="#{{ $icon }}"/></svg><span>{{ $label }}</span></a>
    @endforeach
</nav>
