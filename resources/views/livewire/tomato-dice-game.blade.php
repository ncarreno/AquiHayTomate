<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Dados de Tomate</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Cada tirada combina acción, zona y duración. Se puede saltar o parar.</p>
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
        <h1 class="mt-3 text-3xl font-semibold">{{ $emptyRoll ? 'No quedan dados jugables' : 'Habéis cerrado los dados' }}</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ \App\Enums\CardIntensity::from($intensity)->label() }}</span>
        </div>
        <div class="mt-6 grid gap-3">
            <article class="rounded-[2rem] bg-cream px-6 py-6 text-ink shadow-xl">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Acción</p>
                <p class="mt-3 text-2xl font-semibold">{{ $action?->body }}</p>
            </article>
            <article class="rounded-[2rem] bg-cream px-6 py-6 text-ink shadow-xl">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Zona</p>
                <p class="mt-3 text-2xl font-semibold">{{ $zone?->body }}</p>
            </article>
            <article class="rounded-[2rem] bg-cream px-6 py-6 text-ink shadow-xl">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Duración</p>
                <p class="mt-3 text-2xl font-semibold">{{ $duration?->body }}</p>
            </article>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
            <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
        </div>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
