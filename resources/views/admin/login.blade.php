@extends('layouts.guest')

@section('title', 'Panel interno')

@section('content')
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Uso interno</p>
    <h1 class="mt-3 text-3xl font-semibold">Entrar al panel</h1>
    <p class="mt-4 text-cream/75">Este panel no es público. Entra con el correo y la clave de tu cuenta de administrador.</p>

    <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-2 text-sm">
            Correo
            <input
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none"
                required
            >
        </label>
        @error('email')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror
        <label class="flex flex-col gap-2 text-sm">
            Clave
            <input
                type="password"
                name="password"
                autocomplete="current-password"
                class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none"
                required
            >
        </label>
        @error('password')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror
        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">Entrar</button>
    </form>
@endsection
