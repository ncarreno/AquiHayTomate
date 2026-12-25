@extends('layouts.admin')

@section('title', 'Juegos')

@section('content')
    <h1 class="text-3xl font-semibold">Juegos</h1>
    <p class="mt-3 text-sm text-cream/70">Edita el catálogo sin desplegar código. El contenido de juego no se indexa.</p>

    <div class="mt-8 flex flex-col gap-3">
        @foreach ($games as $game)
            <a href="{{ route('admin.games.edit', $game) }}" class="rounded-3xl border border-cream/10 bg-white/5 p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold">{{ $game->name }}</h2>
                        <p class="mt-1 text-sm text-cream/70">{{ $game->description }}</p>
                    </div>
                    <span class="rounded-full border border-cream/15 px-2 py-1 text-[11px] uppercase tracking-[0.14em] text-cream/50">
                        {{ $game->is_available ? 'Disponible' : 'Oculto' }}
                    </span>
                </div>
                <p class="mt-3 text-xs text-cream/50">{{ $game->decks_count }} mazos · {{ $game->prompts_count }} cartas</p>
            </a>
        @endforeach
    </div>
@endsection
