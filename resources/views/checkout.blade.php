@extends('layouts.app')

@section('title', 'Activar pase')

@section('content')
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Pase de juego</p>
    <h1 class="mt-3 text-3xl font-semibold">Jugad {{ $hours }} horas por {{ $priceEuros }} €</h1>
    <p class="mt-4 text-cream/75">
        El pago abre el mazo en este dispositivo. Si dejas un email, no lo usamos para enviarte publicidad.
    </p>

    @if ($usesFakePayments)
        <p class="mt-4 rounded-2xl border border-tomato/40 bg-tomato/10 p-4 text-sm">
            Entorno de prueba: el botón activa el pase sin cobrar una tarjeta.
            En producción hará falta un procesador que acepte contenido adulto.
        </p>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-2 text-sm">
            Email (opcional)
            <input
                type="email"
                name="email"
                value="{{ old('email') }}"
                class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none"
                placeholder="para recuperar el pase"
            >
        </label>
        @error('email')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror

        <label class="flex items-start gap-3 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">
            <input type="checkbox" name="accept_terms" value="1" class="mt-1" required>
            <span>He leído el <a href="{{ route('legal.notice') }}" class="underline">aviso legal</a> y confirmo que el juego es para adultos que consienten.</span>
        </label>
        @error('accept_terms')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror
        @error('payment')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror

        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">
            {{ $usesFakePayments ? 'Activar pase de prueba' : 'Pagar '.$priceEuros.' €' }}
        </button>
    </form>
@endsection
