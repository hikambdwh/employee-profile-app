<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | MPP</title>
    @vite(['resources/css/app.css', 'resources/css/mpp.css', 'resources/js/app.js'])
</head>
<body class="mpp-app">
    <main class="position-form space-y-4">@yield('register-heading') @yield('content')</main>
    <script type="module">
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && window.frameElement) {
                window.frameElement.closest('dialog')?.close();
            }
        });
    </script>
</body></html>
