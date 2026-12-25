<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#1c1210">
        <meta name="robots" content="noindex,nofollow">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <title>@yield('title', config('app.name'))</title>
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-ink text-cream antialiased">
        <div class="mx-auto flex min-h-screen w-full max-w-lg flex-col justify-center px-5 py-10">
            @yield('content')
            <footer class="mt-10 flex flex-wrap gap-x-4 gap-y-2 text-xs text-cream/50">
                <a href="{{ route('legal.notice') }}" class="underline-offset-4 hover:underline">Aviso legal</a>
                <a href="{{ route('legal.privacy') }}" class="underline-offset-4 hover:underline">Privacidad</a>
                <a href="{{ route('legal.cookies') }}" class="underline-offset-4 hover:underline">Cookies</a>
                <a href="{{ route('legal.terms') }}" class="underline-offset-4 hover:underline">Condiciones</a>
            </footer>
        </div>
    </body>
</html>
