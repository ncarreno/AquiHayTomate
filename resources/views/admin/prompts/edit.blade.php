@extends('layouts.admin')

@section('title', 'Editar carta')

@section('content')
    <a href="{{ route('admin.decks.edit', [$game, $deck]) }}" class="text-sm text-cream/60 underline-offset-4 hover:underline">Volver al mazo</a>
    <h1 class="mt-3 text-3xl font-semibold">Editar carta</h1>
    @include('admin.prompts.form', [
        'action' => route('admin.prompts.update', [$game, $deck, $prompt]),
        'method' => 'PUT',
        'prompt' => $prompt,
    ])
@endsection
