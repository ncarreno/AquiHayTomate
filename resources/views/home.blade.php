@extends('layouts.app')

@section('title', config('app.name'))

@section('content')
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Juegos para parejas</p>
    <h1 class="mt-3 text-4xl font-semibold leading-tight">Aquí hay tomate.</h1>
    <p class="mt-4 text-lg text-cream/75">
        Un mazo de cartas para jugar a dos, en el mismo móvil, durante {{ $hours }} horas.
        Sin cuentas. Sin historial de lo que jugáis.
    </p>

    <div class="mt-8 rounded-3xl border border-cream/10 bg-white/5 p-5">
        <p class="text-sm text-cream/60">Pase de {{ $hours }} horas</p>
        <p class="mt-1 text-3xl font-semibold">{{ $priceEuros }} €</p>
        <p class="mt-2 text-sm text-cream/70">Un pago. Acceso a los juegos hasta que caduque el pase.</p>
    </div>

    @if ($pass)
        <a href="{{ route('lobby') }}" class="mt-8 rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">
            Seguir jugando
        </a>
        <p class="mt-3 text-center text-sm text-cream/60">
            Tu pase caduca el {{ $pass->expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}.
        </p>
    @else
        <a href="{{ route('checkout.show') }}" class="mt-8 rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">
            Activar pase de {{ $hours }} horas
        </a>
    @endif
@endsection
