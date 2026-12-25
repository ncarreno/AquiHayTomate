@extends('layouts.admin')

@section('title', 'Nuevo mazo')

@section('content')
    <a href="{{ route('admin.games.edit', $game) }}" class="text-sm text-cream/60 underline-offset-4 hover:underline">Volver al juego</a>
    <h1 class="mt-3 text-3xl font-semibold">Nuevo mazo</h1>

    <form method="POST" action="{{ route('admin.decks.store', $game) }}" class="mt-8 flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-2 text-sm">
            Identificador
            <input type="text" name="slug" value="{{ old('slug') }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('slug') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Nombre
            <input type="text" name="name" value="{{ old('name') }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('name') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Descripción
            <input type="text" name="description" value="{{ old('description') }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        <label class="flex flex-col gap-2 text-sm">
            Orden
            <input type="number" name="sort_order" value="{{ old('sort_order', 1) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        <label class="flex items-center gap-3 text-sm">
            <input type="checkbox" name="is_active" value="1" checked>
            Mazo activo
        </label>
        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">Crear mazo</button>
    </form>
@endsection
