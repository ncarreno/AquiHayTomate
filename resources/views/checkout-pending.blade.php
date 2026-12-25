@extends('layouts.app')

@section('title', 'Confirmando el pago')

@section('content')
    <h1 class="text-3xl font-semibold">Estamos confirmando el pago</h1>
    <p class="mt-4 text-cream/75">
        Si el procesador ya ha cobrado, el pase se activará en unos segundos.
        Recarga esta página o vuelve al inicio.
    </p>
    <a href="{{ route('checkout.success', ['reference' => $reference]) }}" class="mt-8 rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">
        Comprobar de nuevo
    </a>
@endsection
