<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#1c1210">
        <meta name="robots" content="noindex,nofollow">
        <title>@yield('title', config('app.name'))</title>
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-ink text-cream antialiased">
        <div class="mx-auto flex min-h-screen w-full max-w-lg flex-col justify-center px-5 py-10">
            @yield('content')
        </div>
    </body>
</html>
