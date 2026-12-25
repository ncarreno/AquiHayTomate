<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#1c1210">
        <meta name="robots" content="noindex,nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">

        <title>@yield('title', config('app.name'))</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-ink text-cream antialiased">
        <div class="mx-auto flex min-h-screen w-full max-w-lg flex-col px-5 py-6">
            <header class="mb-8 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-sm font-semibold tracking-wide">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-tomato text-base">●</span>
                    {{ config('app.name') }}
                </a>
                <span class="rounded-full border border-cream/15 px-3 py-1 text-xs text-cream/70">+18</span>
            </header>

            <main class="flex flex-1 flex-col">
                @yield('content')
            </main>

            <footer class="mt-10 flex flex-wrap gap-x-4 gap-y-2 text-xs text-cream/50">
                <a href="{{ route('legal.notice') }}" class="underline-offset-4 hover:underline">Aviso legal</a>
                <a href="{{ route('legal.privacy') }}" class="underline-offset-4 hover:underline">Privacidad</a>
                <a href="{{ route('legal.cookies') }}" class="underline-offset-4 hover:underline">Cookies</a>
                <a href="{{ route('legal.terms') }}" class="underline-offset-4 hover:underline">Condiciones</a>
                <span>Solo para adultos.</span>
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
