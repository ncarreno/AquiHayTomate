@extends('layouts.admin')

@section('title', 'Administradores')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Administradores</h1>
            <p class="mt-3 text-sm text-cream/70">Cada cuenta entra con su propio correo. Estas direcciones servirán para avisos y tareas programadas.</p>
        </div>
        <a href="{{ route('admin.administrators.create') }}" class="rounded-full border border-cream/20 px-4 py-2 text-sm">Nuevo administrador</a>
    </div>

    <div class="mt-8 flex flex-col gap-3">
        @foreach ($administrators as $administrator)
            <div class="rounded-3xl border border-cream/10 bg-white/5 p-5">
                <h2 class="text-xl font-semibold">{{ $administrator->name }}</h2>
                <p class="mt-1 text-sm text-cream/70">{{ $administrator->email }}</p>
            </div>
        @endforeach
    </div>
@endsection
