@extends('layouts.app')

@section('title', 'Jugar')

@section('content')
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Pase activo</p>
    <h1 class="mt-3 text-3xl font-semibold">Elegid un juego</h1>
    <p class="mt-3 text-lg font-medium">{{ $pass->remainingLabel() }}</p>
    <p class="mt-1 text-sm text-cream/70">
        Caduca el {{ $pass->expires_at->format('d/m/Y H:i') }}.
    </p>

    @if ($resumeUrl)
        <div class="mt-5 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">
            <p class="font-medium">Guarda este enlace para reabrir el pase mientras siga activo:</p>
            <p class="mt-2 break-all text-cream/70">{{ $resumeUrl }}</p>
        </div>
    @endif

    <button
        type="button"
        data-vibrate-toggle
        class="mt-5 self-start rounded-full border border-cream/20 px-4 py-2 text-sm"
        aria-pressed="false"
    >
        Vibración desactivada
    </button>

    @if (! $sessionReady)
        <div class="mt-8 rounded-3xl border border-tomato/40 bg-tomato/10 p-5">
            <h2 class="text-xl font-semibold">Antes de jugar</h2>
            <p class="mt-2 text-sm text-cream/75">
                Acordad límites, intensidad máxima y una palabra de seguridad. El consentimiento va antes de cada sesión.
            </p>
            <a href="{{ route('session.consent') }}" class="mt-5 inline-flex rounded-full bg-tomato px-5 py-3 font-semibold text-white">
                Preparar la sesión
            </a>
        </div>
    @else
        <div class="mt-6 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">
            <p>
                Palabra de seguridad:
                <span class="font-semibold">{{ $playSession->safeword($pass) }}</span>
            </p>
            <p class="mt-1 text-cream/70">
                Intensidad máxima: {{ $playSession->maxIntensity($pass)?->label() }}
                · {{ $playSession->mode($pass)?->label() }}
            </p>
            @if ($playSession->mode($pass) === \App\Enums\PlayMode::TwoDevices)
                <p class="mt-2 text-cream/70">
                    El modo de dos móviles está preparado. Cread una sala o uníos con el código de la otra persona.
                </p>
                <a href="{{ route('rooms.lobby') }}" class="mt-3 inline-flex rounded-full bg-tomato px-4 py-2 text-sm font-semibold text-white">
                    Abrir la sala
                </a>
            @endif
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('session.consent') }}" class="text-cream/70 underline-offset-4 hover:underline">Cambiar consentimiento</a>
                <form method="POST" action="{{ route('session.destroy') }}">
                    @csrf
                    <button type="submit" class="text-cream/70 underline-offset-4 hover:underline">Cerrar sesión</button>
                </form>
            </div>
        </div>
    @endif

    <div class="mt-8 flex flex-col gap-8">
        @foreach ($categories as $category)
            <section>
                <h2 class="text-sm uppercase tracking-[0.2em] text-tomato">{{ $category['label'] }}</h2>
                <div class="mt-3 flex flex-col gap-3">
                    @foreach ($category['games'] as $game)
                        @if ($game['available'] && $sessionReady)
                            <a href="{{ route($game['route']) }}" class="rounded-3xl border border-cream/10 bg-white/5 p-5">
                                <h3 class="text-xl font-semibold">{{ $game['name'] }}</h3>
                                <p class="mt-2 text-sm text-cream/70">{{ $game['description'] }}</p>
                            </a>
                        @elseif ($game['available'])
                            <div class="rounded-3xl border border-cream/10 bg-white/5 p-5 opacity-70">
                                <h3 class="text-xl font-semibold">{{ $game['name'] }}</h3>
                                <p class="mt-2 text-sm text-cream/70">{{ $game['description'] }}</p>
                                <p class="mt-3 text-xs uppercase tracking-[0.16em] text-cream/50">Completad el consentimiento para jugar</p>
                            </div>
                        @else
                            <div class="rounded-3xl border border-cream/10 bg-white/5 p-5 opacity-60">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-xl font-semibold">{{ $game['name'] }}</h3>
                                    <span class="rounded-full border border-cream/15 px-2 py-1 text-[11px] uppercase tracking-[0.14em] text-cream/50">No disponible</span>
                                </div>
                                <p class="mt-2 text-sm text-cream/70">{{ $game['description'] }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
