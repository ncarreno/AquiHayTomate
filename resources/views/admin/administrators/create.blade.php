@extends('layouts.admin')

@section('title', 'Nuevo administrador')

@section('content')
    <a href="{{ route('admin.administrators.index') }}" class="text-sm text-cream/60 underline-offset-4 hover:underline">Volver a administradores</a>
    <h1 class="mt-3 text-3xl font-semibold">Nuevo administrador</h1>

    <form method="POST" action="{{ route('admin.administrators.store') }}" class="mt-8 flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-2 text-sm">
            Nombre
            <input type="text" name="name" value="{{ old('name') }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('name') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Correo
            <input type="email" name="email" value="{{ old('email') }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('email') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Clave
            <input type="password" name="password" autocomplete="new-password" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('password') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Confirmar clave
            <input type="password" name="password_confirmation" autocomplete="new-password" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">Crear administrador</button>
    </form>
@endsection
