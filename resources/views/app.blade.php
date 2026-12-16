<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <style>
            html {
                background-color: var(--background, #f7f5f0);
            }
        </style>

        <script>
            try {
                if (localStorage.getItem('libracore-theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch {}
        </script>

        <link rel="icon" href="/images/libracore-logo.png" type="image/png">
        <link rel="apple-touch-icon" href="/images/libracore-logo.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'LibraCore') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
