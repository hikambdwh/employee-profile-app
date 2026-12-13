<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Manpower Planning</title>
    @vite(['resources/css/app.css', 'resources/css/mpp.css'])
</head>
<body class="mpp-app mpp-guest">
    <header class="mpp-guest-brand"><img src="{{ asset('img/kanmo-logo.jpeg') }}" alt="Kanmo Group" width="40" height="40"><h1>Manpower Planning</h1><span>Internal use only</span></header>
    <main class="mpp-guest-main"><div class="mpp-guest-form">@yield('content')</div></main>
    @stack('scripts')
</body></html>
