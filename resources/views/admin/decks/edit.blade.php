@extends('layouts.admin')

@section('title', 'Editar '.$deck->name)

@section('content')
    <a href="{{ route('admin.games.edit', $game) }}" class="text-sm text-cream/60 underline-offset-4 hover:underline">Volver al juego</a>
    <h1 class="mt-3 text-3xl font-semibold">{{ $deck->name }}</h1>

    <form method="POST" action="{{ route('admin.decks.update', [$game, $deck]) }}" class="mt-8 flex flex-col gap-4">
        @csrf
        @method('PUT')
        <label class="flex flex-col gap-2 text-sm">
            Identificador
            <input type="text" name="slug" value="{{ old('slug', $deck->slug) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('slug') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Nombre
            <input type="text" name="name" value="{{ old('name', $deck->name) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        @error('name') <p class="text-sm text-tomato">{{ $message }}</p> @enderror
        <label class="flex flex-col gap-2 text-sm">
            Descripción
            <input type="text" name="description" value="{{ old('description', $deck->description) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        <label class="flex flex-col gap-2 text-sm">
            Orden
            <input type="number" name="sort_order" value="{{ old('sort_order', $deck->sort_order) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        </label>
        <label class="flex items-center gap-3 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $deck->is_active))>
            Mazo activo
        </label>
        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">Guardar mazo</button>
    </form>

    <div class="mt-10 flex items-center justify-between gap-3">
        <h2 class="text-2xl font-semibold">Cartas</h2>
        <a href="{{ route('admin.prompts.create', [$game, $deck]) }}" class="rounded-full border border-cream/20 px-4 py-2 text-sm">Nueva carta</a>
    </div>

    <div class="mt-4 flex flex-col gap-3">
        @foreach ($prompts as $prompt)
            <a href="{{ route('admin.prompts.edit', [$game, $deck, $prompt]) }}" class="rounded-2xl border border-cream/10 bg-white/5 p-4">
                <p class="text-xs uppercase tracking-[0.16em] text-cream/50">{{ $prompt->intensity->label() }} · {{ $prompt->is_active ? 'Activa' : 'Inactiva' }}</p>
                <p class="mt-2 text-sm">{{ $prompt->body }}</p>
            </a>
        @endforeach
    </div>
@endsection
