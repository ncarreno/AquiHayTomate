@extends('layouts.app')

@section('title', 'Aviso legal')

@section('content')
    <h1 class="text-3xl font-semibold">Aviso legal</h1>
    <div class="mt-4 flex flex-col gap-4 text-sm leading-6 text-cream/75">
        <p>{{ config('app.name') }} es un juego digital para parejas adultas. El acceso está reservado a personas de 18 años o más.</p>
        <p>Las cartas proponen retos. Cada persona puede saltar cualquier carta o detener la partida en cualquier momento.</p>
        <p>El pase de juego dura {{ (int) config('game.pass_hours') }} horas desde la activación.</p>
        <p>Este texto es un borrador del MVP y deberá revisarse antes de publicar el servicio.</p>
    </div>
@endsection
