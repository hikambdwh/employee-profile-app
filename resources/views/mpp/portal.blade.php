<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application Portal | Kanmo HR</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="kanmo-page">
    <main class="mx-auto max-w-5xl px-5 py-12 sm:py-20">
        <header class="mb-12 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-kanmo-600">Kanmo HR</p>
                <h1 class="text-3xl font-bold">Application Portal</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit"
                    class="kanmo-btn-secondary">Sign out</button></form>
        </header>
        <h2 class="text-xl font-semibold">Welcome, {{ auth()->user()->name }}</h2>
        <p class="mb-6 mt-1 text-slate-600">Select an application to continue.</p>
        <div class="grid gap-5 sm:grid-cols-2">
            @if ($profileRoute)
                <a href="{{ route($profileRoute) }}" class="kanmo-card kanmo-card-interactive block p-6">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Employee data</p>
                    <h3 class="mt-3 text-xl font-bold">Profile Completion</h3>
                    <p class="mt-2 text-sm text-slate-600">Manage employee profiles and personal information.</p>
                    <p class="mt-8 font-semibold text-kanmo-700">Open application &rarr;</p>
                </a>
            @endif
            <a href="{{ route('mpp.dashboard') }}" class="kanmo-card kanmo-card-interactive block p-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Workforce planning</p>
                <h3 class="mt-3 text-xl font-bold">Man Power Planning</h3>
                <p class="mt-2 text-sm text-slate-600">Prepare annual manpower plans and review headcount.</p>
                <p class="mt-8 font-semibold text-kanmo-700">Open application &rarr;</p>
            </a>
        </div>
    </main>
</body>

</html>
