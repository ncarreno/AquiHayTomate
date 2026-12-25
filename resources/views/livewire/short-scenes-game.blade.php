<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Escenas cortas</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Guiones originales de 5 a 10 minutos entre adultos que consienten.</p>
        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button type="button" wire:click="chooseIntensity('{{ $level->value }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin de la escena</p>
        <h1 class="mt-3 text-3xl font-semibold">{{ $deckExhausted ? 'Se acabó el guion' : 'Habéis cerrado la escena' }}</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} {{ $completedCount === 1 ? 'paso' : 'pasos' }} y saltasteis {{ $skippedCount }}.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra escena</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif ($timeUp)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Tiempo</p>
        <h1 class="mt-3 text-3xl font-semibold">Se acabó el tiempo de la escena</h1>
        <p class="mt-4 text-cream/75">Salid del papel con calma. Nadie tiene que seguir.</p>
        <button type="button" wire:click="finish" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Cerrar</button>
    @elseif ($scene === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Escenas cortas</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid el guion</h1>
        <p class="mt-3 text-cream/70">Desconocidos, reencuentro o masaje profesional ficticio. Siempre se puede saltar o parar.</p>
        @if ($scenes === [])
            <p class="mt-6 text-cream/75">Con los límites de ahora no queda ninguna escena jugable.</p>
            <a href="{{ route('lobby') }}" class="mt-8 rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">Volver al lobby</a>
        @else
            <div class="mt-8 flex flex-col gap-3">
                @foreach ($scenes as $slug => $label)
                    <button type="button" wire:click="chooseScene('{{ $slug }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                        <span class="text-xl font-semibold">{{ $label }}</span>
                    </button>
                @endforeach
            </div>
        @endif
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif ($durationMinutes === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">{{ $sceneLabel }}</p>
        <h1 class="mt-3 text-3xl font-semibold">¿Cuánto dura la escena?</h1>
        <p class="mt-3 text-cream/70">Entre 5 y 10 minutos. El tiempo se puede cortar cuando queráis.</p>
        <div class="mt-8 grid grid-cols-3 gap-3">
            @foreach ($durations as $minutes)
                <button type="button" wire:click="start({{ $minutes }})" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-center">
                    <span class="text-xl font-semibold">{{ $minutes }} min</span>
                </button>
            @endforeach
        </div>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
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
            <p class="mt-4 text-sm uppercase tracking-[0.2em] text-tomato">{{ $sceneLabel }}</p>
            <p class="mt-2 text-sm text-cream/60">{{ $remainingCount }} {{ $remainingCount === 1 ? 'paso restante' : 'pasos restantes' }}</p>
            <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
                <p class="text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
            </article>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
                <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Siguiente</button>
            </div>
            <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
        </div>
    @endif
</div>
