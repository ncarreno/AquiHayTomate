<div class="flex flex-1 flex-col" data-game-stage wire:poll.2s>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif (! $bothPresent)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Retos secretos</p>
        <h1 class="mt-3 text-3xl font-semibold">Falta la otra persona</h1>
        <p class="mt-3 text-cream/70">Cuando entre con el código, podréis empezar.</p>
        <a href="{{ route('rooms.lobby') }}" class="mt-8 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver a la sala</a>
    @elseif ($intensity === null && ! $finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Retos secretos</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Uno recibe la instrucción. El otro no la ve hasta revelarla. Se puede saltar.</p>
        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button type="button" wire:click="start('{{ $level->value }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($finished || $phase === 'finished')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin de la partida</p>
        <h1 class="mt-3 text-3xl font-semibold">Los retos secretos se han cerrado</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}. El detalle de esta ronda ya no está.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('rooms.lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver a la sala</a>
    @elseif ($phase === 'revealed')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Reto revelado</p>
        <h1 class="mt-3 text-3xl font-semibold">Ahora lo veis los dos</h1>
        <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-2xl font-semibold leading-snug">{{ $visibleChallenge }}</p>
        </article>
        <button type="button" wire:click="next" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Siguiente reto</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @else
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Turno de {{ $turnLabel }}</p>
        @if ($isActor)
            <h1 class="mt-3 text-3xl font-semibold">Tu reto secreto</h1>
            <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
                <p class="text-2xl font-semibold leading-snug">{{ $visibleChallenge }}</p>
            </article>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
                <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho, revelar</button>
            </div>
        @else
            <h1 class="mt-3 text-3xl font-semibold">Tu pareja tiene un reto secreto</h1>
            <p class="mt-4 text-cream/75">No verás la instrucción hasta que la revele. Podéis parar cuando queráis.</p>
        @endif
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
