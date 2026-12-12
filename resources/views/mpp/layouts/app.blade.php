<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MPP') | Kanmo HR</title>
    @vite(['resources/css/app.css', 'resources/css/mpp.css', 'resources/js/app.js'])
</head>
<body class="mpp-app">
@php
    $contextBatch = request()->route('batch');
    $hrod = auth()->user()->can('manage-mpp');
    $hod = auth()->user()->can('access-mpp-hod');
@endphp
<a class="mpp-skip" href="#mpp-content">Skip to content</a>
@include('mpp.layouts.symbols')
<div class="mpp-frame" x-data="{ collapsed: false }" x-init="(() => { try { collapsed = localStorage.getItem('mpp-sidebar') === 'collapsed' } catch {} })()" :class="{ 'is-collapsed': collapsed }">
    <aside id="workspace-sidebar" class="workspace-sidebar">
        @include('mpp.layouts.navigation')
        <div class="sidebar-account"><strong>{{ auth()->user()->name }}</strong><small>{{ $hrod ? 'HROD' : 'HOD' }}</small></div>
    </aside>
    <dialog aria-label="MPP navigation menu" class="mpp-drawer" id="mpp-drawer">
        <button type="button" class="mpp-close" onclick="this.closest('dialog').close()">Close menu</button>
        @include('mpp.layouts.navigation')
    </dialog>
    <div class="min-w-0">
        <header class="mpp-topbar">
            <button class="kanmo-btn-secondary mpp-menu" type="button" aria-haspopup="dialog" aria-controls="mpp-drawer" onclick="document.getElementById('mpp-drawer').showModal()">Menu</button>
            <button type="button" class="sidebar-toggle" aria-controls="workspace-sidebar" :aria-expanded="!collapsed" @click="collapsed = !collapsed; try { localStorage.setItem('mpp-sidebar', collapsed ? 'collapsed' : 'expanded') } catch {}" aria-label="Toggle sidebar"><svg class="mpp-icon"><use href="#panel"/></svg></button>
            <nav aria-label="Breadcrumb" class="mpp-breadcrumb hidden sm:flex"><a href="{{ route('mpp.dashboard') }}">{{ $contextBatch?->name ?? 'MPP' }}</a><span>/</span>@yield('title')</nav>
            <div class="mpp-account"><div><strong>{{ auth()->user()->name }}</strong><small>{{ collect([$hrod ? 'HROD' : null, $hod ? 'HOD' : null])->filter()->join(' / ') }}</small></div>
            <form method="POST" action="{{ route('mpp.logout') }}">@csrf<button class="kanmo-btn-secondary">Sign out</button></form></div>
        </header>
        <main id="mpp-content" class="mpp-content space-y-6">
            @if(session('success'))<p class="mpp-flash" role="status">{{ session('success') }}</p>@endif
            @if(request()->routeIs('mpp.hod.batches.show'))
                <p id="drawer-feedback" class="mpp-flash" role="status" hidden></p>
                <script type="module">
                    if (window === window.top) {
                        const message = sessionStorage.getItem('mpp-position-message');
                        if (message) {
                            const feedback = document.getElementById('drawer-feedback');
                            feedback.textContent = message;
                            feedback.hidden = false;
                            sessionStorage.removeItem('mpp-position-message');
                        }
                    }
                </script>
            @endif
            @yield('register-heading')
            @if($contextBatch || request()->routeIs('mpp.dashboard', 'mpp.hod.index'))
                <x-mpp.workflow-stepper :batch="$contextBatch" />
            @endif
            @if($contextBatch && $hrod && !request()->routeIs('mpp.hod.*'))
                <nav class="mpp-tabs" aria-label="Batch navigation">
                    @foreach(['mpp.batches.show' => 'Overview', 'mpp.positions.index' => 'Working positions', 'mpp.assignments.index' => 'HOD assignments', 'mpp.batches.submissions' => 'Submissions', 'mpp.batches.changes' => 'Baseline & audit'] as $route => $label)
                        @if($contextBatch->published_at || !in_array($route, ['mpp.batches.submissions', 'mpp.batches.changes']))
                            <a href="{{ route($route, $contextBatch) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                        @endif
                    @endforeach
                </nav>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body></html>
