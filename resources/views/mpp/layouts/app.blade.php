<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MPP') | Kanmo HR</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="kanmo-page">
    <div class="min-h-screen lg:grid lg:grid-cols-[250px_minmax(0,1fr)]">
        <aside class="border-b border-stone-200 bg-white px-5 py-6 lg:border-b-0 lg:border-r">
            <a href="{{ route('mpp.dashboard') }}" class="block">
                <span class="text-xs font-bold uppercase tracking-widest text-kanmo-600">Kanmo HR</span>
                <span class="block text-lg font-bold text-slate-900">Man Power Planning</span>
            </a>
            <nav class="mt-8 flex flex-wrap gap-2 lg:flex-col" aria-label="MPP navigation">
                <a class="kanmo-btn-ghost {{ request()->routeIs('mpp.dashboard') ? 'bg-kanmo-50 text-kanmo-700' : '' }}"
                    href="{{ route('mpp.dashboard') }}">Dashboard</a>
                @can('manage-mpp')
                    <a class="kanmo-btn-ghost {{ request()->routeIs('mpp.users.*') ? 'bg-kanmo-50 text-kanmo-700' : '' }}"
                        href="{{ route('mpp.users.index') }}">User Management</a>
                    <a class="kanmo-btn-ghost {{ request()->routeIs('mpp.batches.*') ? 'bg-kanmo-50 text-kanmo-700' : '' }}"
                        href="{{ route('mpp.batches.index') }}">Batch Management</a>
                @endcan
                @can('access-mpp-hod')
                    <a class="kanmo-btn-ghost {{ request()->routeIs('mpp.hod.*') ? 'bg-kanmo-50 text-kanmo-700' : '' }}"
                        href="{{ route('mpp.hod.index') }}">HOD Workspace</a>
                @endcan
                <a class="kanmo-btn-ghost" href="{{ route('home') }}">Application Portal</a>
            </nav>
        </aside>
        <div class="min-w-0">
            <header
                class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 bg-white px-5 py-4 sm:px-8">
                <span class="text-sm font-semibold text-slate-600">HR / MPP</span>
                <div class="flex items-center gap-3 text-sm">
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('mpp.logout') }}">@csrf <button class="kanmo-btn-secondary"
                            type="submit">Sign out</button></form>
                </div>
            </header>
            <main class="mx-auto max-w-7xl space-y-6 p-5 sm:p-8">
                @if (session('success'))
                    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                        {{ session('success') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>
