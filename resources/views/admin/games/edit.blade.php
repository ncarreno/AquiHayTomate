@extends('layouts.admin')

@section('title', 'Editar '.$game->name)

@section('content')
    <a href="{{ route('admin.games.index') }}" class="text-sm text-cream/60 underline-offset-4 hover:underline">Volver a juegos</a>
    <h1 class="mt-3 text-3xl font-semibold">{{ $game->name }}</h1>

    <form method="POST" action="{{ route('admin.games.update', $game) }}" class="mt-8 flex flex-col gap-4">
        @csrf
        @method('PUT')
        <label class="flex flex-col gap-2 text-sm">
            Nombre
            <input type="text" name="name" value="{{ old('name', $game->name) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('name') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

        <label class="flex flex-col gap-2 text-sm">
            Categoría
            <select name="category" class="rounded-2xl border border-cream/15 bg-ink px-4 py-3 text-cream outline-none">
                @foreach ($categories as $slug => $label)
                    <option value="{{ $slug }}" @selected(old('category', $game->category) === $slug)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @error('category') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

        <label class="flex flex-col gap-2 text-sm">
            Descripción
            <textarea name="description" rows="3" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">{{ old('description', $game->description) }}</textarea>
        </label>
        @error('description') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

        <label class="flex flex-col gap-2 text-sm">
            Duración (minutos)
            <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $game->duration_minutes) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>

        <label class="flex flex-col gap-2 text-sm">
            Material
            <input type="text" name="material" value="{{ old('material', $game->material) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('material') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

        <label class="flex flex-col gap-2 text-sm">
            Orden
            <input type="number" name="sort_order" value="{{ old('sort_order', $game->sort_order) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>

        <label class="flex items-center gap-3 text-sm">
            <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $game->is_available))>
            Disponible en el lobby
        </label>

        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">Guardar juego</button>
    </form>

    <div class="mt-10 flex items-center justify-between gap-3">
        <h2 class="text-2xl font-semibold">Mazos</h2>
        <a href="{{ route('admin.decks.create', $game) }}" class="rounded-full border border-cream/20 px-4 py-2 text-sm">Nuevo mazo</a>
    </div>

    <div class="mt-4 flex flex-col gap-3">
        @foreach ($game->decks as $deck)
            <a href="{{ route('admin.decks.edit', [$game, $deck]) }}" class="rounded-2xl border border-cream/10 bg-white/5 p-4">
                <p class="font-semibold">{{ $deck->name }}</p>
                <p class="mt-1 text-sm text-cream/60">{{ $deck->slug }} · {{ $deck->is_active ? 'Activo' : 'Inactivo' }}</p>
            </a>
        @endforeach
    </div>
@endsection
