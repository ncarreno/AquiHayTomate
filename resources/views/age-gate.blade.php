@extends('layouts.guest')

@section('title', 'Confirmación de edad')

@section('content')
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Solo adultos</p>
    <h1 class="mt-3 text-3xl font-semibold leading-tight">¿Tienes 18 años o más?</h1>
    <p class="mt-4 text-cream/75">
        {{ config('app.name') }} es un juego de intimidad para parejas adultas.
        El contenido es erótico y está pensado para mayores de edad.
    </p>

    <form method="POST" action="{{ route('age-gate.store') }}" class="mt-8 flex flex-col gap-4">
        @csrf
        <label class="flex items-start gap-3 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">
            <input type="checkbox" name="is_adult" value="1" class="mt-1" required>
            <span>Confirmo que tengo 18 años o más y que quiero entrar.</span>
        </label>
        @error('is_adult')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror
        <button type="submit" class="rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">
            Entrar
        </button>
    </form>

    <a href="{{ route('age-gate.leave') }}" class="mt-4 text-center text-sm text-cream/60 underline-offset-4 hover:underline">
        No, salir
    </a>
@endsection
