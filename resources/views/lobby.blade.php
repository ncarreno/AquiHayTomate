@extends('layouts.app')

@section('title', 'Jugar')

@section('content')
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Pase activo</p>
    <h1 class="mt-3 text-3xl font-semibold">Elegid un juego</h1>
    <p class="mt-3 text-cream/70">
        Caduca el {{ $pass->expires_at->format('d/m/Y H:i') }}.
    </p>

    @if (session('resume_url'))
        <div class="mt-5 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">
            <p class="font-medium">Guarda este enlace para reabrir el pase en otro momento:</p>
            <p class="mt-2 break-all text-cream/70">{{ session('resume_url') }}</p>
        </div>
    @endif

    <a href="{{ route('games.cards') }}" class="mt-8 rounded-3xl border border-cream/10 bg-white/5 p-5">
        <p class="text-sm text-tomato">Primer juego</p>
        <h2 class="mt-1 text-2xl font-semibold">Cartas de Tomate</h2>
        <p class="mt-2 text-sm text-cream/70">Sacad cartas por intensidad: suave, medio o intenso. Se puede saltar cualquiera.</p>
    </a>
@endsection
