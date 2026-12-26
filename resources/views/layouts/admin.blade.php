<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#1c1210">
        <meta name="robots" content="noindex,nofollow,noarchive">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Panel interno')</title>
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-ink text-cream antialiased">
        <div class="mx-auto flex min-h-screen w-full max-w-4xl flex-col px-5 py-6">
            <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('admin.games.index') }}" class="text-sm font-semibold tracking-wide">Panel interno</a>
                    <a href="{{ route('admin.administrators.index') }}" class="text-sm text-cream/70 underline-offset-4 hover:underline">Administradores</a>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    @if (auth('admin')->user())
                        <span class="text-sm text-cream/60">{{ auth('admin')->user()->name }}</span>
                    @endif
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-cream/70 underline-offset-4 hover:underline">Salir</button>
                    </form>
                </div>
            </header>
            <main class="flex flex-1 flex-col">
                @if (session('status'))
                    <p class="mb-4 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">{{ session('status') }}</p>
                @endif
                @yield('content')
            </main>
        </div>
    </body>
</html>
