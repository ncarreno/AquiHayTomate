<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Masaje guiado</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Cada zona pide consentimiento. Se puede saltar o parar en cualquier momento.</p>
        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button type="button" wire:click="start('{{ $level->value }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin de la partida</p>
        <h1 class="mt-3 text-3xl font-semibold">El masaje se ha cerrado</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} zonas y saltasteis {{ $skippedCount }}.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif (! $zoneAccepted)
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ $remainingCount }} zonas</span>
        </div>
        <p class="mt-6 text-sm uppercase tracking-[0.2em] text-tomato">Consentimiento de zona</p>
        <article class="mt-4 flex min-h-48 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
        </article>
        <button type="button" wire:click="acceptZone" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Esta zona sí</button>
        <button type="button" wire:click="skip" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar zona</button>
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
            <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">{{ $zoneTimeUp ? 'Tiempo de la zona' : 'Masaje en curso' }}</p>
                <p class="mt-4 text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
            </article>
            <button type="button" wire:click="complete" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Zona hecha</button>
            <button type="button" wire:click="skip" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar zona</button>
            <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
        </div>
    @endif
</div>
