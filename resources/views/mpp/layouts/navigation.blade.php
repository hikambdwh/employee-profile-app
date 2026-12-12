<a class="mpp-brand" href="{{ route('mpp.dashboard') }}"><img src="{{ asset('img/kanmo-logo.jpeg') }}" alt="Kanmo Group" width="32" height="32"><strong>Manpower Planning</strong></a>
<nav aria-label="MPP navigation" class="mpp-nav">
    @if($hrod)
        <a href="{{ route('mpp.dashboard') }}" @if(request()->routeIs('mpp.dashboard')) aria-current="page" @endif>Dashboard</a>
        <a href="{{ route('mpp.batches.index') }}" @if(request()->routeIs('mpp.batches.*','mpp.imports.*','mpp.assignments.*','mpp.positions.*')) aria-current="page" @endif>Batch Management</a>
        <a href="{{ route('mpp.users.index') }}" @if(request()->routeIs('mpp.users.*')) aria-current="page" @endif>User Management</a>
    @endif
    @if($hod)<a href="{{ route('mpp.hod.index') }}" @if(request()->routeIs('mpp.hod.*')) aria-current="page" @endif>HOD Workspace</a>@endif
    <a class="mpp-portal-link" href="{{ route('home') }}">Application Portal <span aria-hidden="true">↗</span></a>
</nav>
