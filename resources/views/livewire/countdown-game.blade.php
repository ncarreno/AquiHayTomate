<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cuenta atrás</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Durante unos minutos hay caricias. Al final hay un límite acordado.</p>
        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button type="button" wire:click="chooseIntensity('{{ $level->value }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($durationMinutes === null && ! $finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cuenta atrás</p>
        <h1 class="mt-3 text-3xl font-semibold">¿Cuántos minutos?</h1>
        <div class="mt-8 grid grid-cols-2 gap-3">
            @foreach ($durations as $minutes)
                <button type="button" wire:click="start({{ $minutes }})" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $minutes }} min</span>
                </button>
            @endforeach
        </div>
    @elseif ($finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin de la partida</p>
        <h1 class="mt-3 text-3xl font-semibold">La cuenta atrás se ha cerrado</h1>
        <p class="mt-4 text-cream/75">Saltasteis {{ $skippedCount }} consignas.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif ($timeUp)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Tiempo</p>
        <h1 class="mt-3 text-3xl font-semibold">Se acabó la cuenta atrás</h1>
        <article class="mt-6 rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Límite acordado</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $limit?->body }}</p>
        </article>
        <button type="button" wire:click="finish" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Cerrar</button>
    @else
        <div
            class="flex flex-1 flex-col"
            x-data="{
                endsAt: {{ $timerEndsAt ?? 'null' }},
                remaining: {{ $remainingSeconds }},
                running: {{ $timerRunning ? 'true' : 'false' }},
                label() {
                    const minutes = Math.floor(this.remaining / 60);
                    const seconds = String(this.remaining % 60).padStart(2, '0');
                    return minutes + ':' + seconds;
                },
                tick() {
                    if (! this.running || ! this.endsAt) return;
                    this.remaining = Math.max(0, this.endsAt - Math.floor(Date.now() / 1000));
                    if (this.remaining === 0) {
                        this.running = false;
                        $wire.timerFinished();
                    }
                }
            }"
            x-init="setInterval(() => tick(), 250)"
        >
            <div class="flex items-center justify-between text-sm text-cream/60">
                <span>Turno de {{ $turnLabel }}</span>
                <span class="text-2xl font-semibold text-cream" x-text="label()">{{ $remainingLabel }}</span>
            </div>
            <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Mientras corre el tiempo</p>
                <p class="mt-4 text-2xl font-semibold leading-snug">{{ $activity?->body ?? 'Seguid con caricias suaves hasta que suene el final.' }}</p>
            </article>
            <p class="mt-4 text-sm text-cream/60">{{ $limit?->body }}</p>
            <button type="button" wire:click="skip" class="mt-6 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar consigna</button>
            <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
        </div>
    @endif
</div>
