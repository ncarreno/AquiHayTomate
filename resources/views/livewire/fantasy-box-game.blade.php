<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($phase === 'intensity')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Caja de fantasías</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Cada uno escribe en el momento. Solo se juega lo que ambos aceptan. El texto no se guarda al cerrar.</p>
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
        <h1 class="mt-3 text-3xl font-semibold">La caja se ha vaciado</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}. El texto de esta sesión ya no está.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif ($phase === 'write')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Caja de fantasías</p>
        <h1 class="mt-3 text-3xl font-semibold">Escribe, {{ $turnLabel }}</h1>
        <p class="mt-3 text-cream/70">Pasa el móvil. Lo que escribas no lo ve el otro hasta que ambos hayáis terminado. Nada de esto se guarda.</p>
        <ul class="mt-6 flex flex-col gap-2">
            @foreach ($visibleFantasies as $fantasy)
                <li class="rounded-2xl border border-cream/10 bg-white/5 px-4 py-3">{{ $fantasy }}</li>
            @endforeach
        </ul>
        <div class="mt-4 flex gap-2">
            <input type="text" wire:model="draft" maxlength="140" placeholder="Una fantasía de esta sesión" class="flex-1 rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
            <button type="button" wire:click="addFantasy" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Añadir</button>
        </div>
        @if ($visibleSuggestions !== [])
            <p class="mt-6 text-sm text-cream/60">Sugerencias filtradas, por si os sirven:</p>
            <div class="mt-3 flex flex-col gap-2">
                @foreach ($visibleSuggestions as $index => $suggestion)
                    <button type="button" wire:click="useSuggestion({{ $index }})" class="rounded-2xl border border-cream/10 bg-white/5 px-4 py-3 text-left text-sm">{{ $suggestion }}</button>
                @endforeach
            </div>
        @endif
        <button type="button" wire:click="finishWriting" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white" @disabled($visibleFantasies === [])>He terminado de escribir</button>
        <button type="button" wire:click="skip" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar turno</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif ($phase === 'vote')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Caja de fantasías</p>
        <h1 class="mt-3 text-3xl font-semibold">Marca, {{ $turnLabel }}</h1>
        <p class="mt-3 text-cream/70">Solo se jugará lo que los dos aceptéis. Tus marcas no se enseñan al otro.</p>
        <ul class="mt-6 flex flex-col gap-3">
            @foreach ($visibleBox as $index => $fantasy)
                <li class="rounded-2xl border border-cream/10 bg-white/5 p-4">
                    <p>{{ $fantasy }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" wire:click="vote({{ $index }}, true)" class="rounded-full px-3 py-2 text-sm font-semibold {{ ($visibleVotes[$index] ?? null) === true ? 'bg-tomato text-white' : 'border border-cream/20' }}">Sí</button>
                        <button type="button" wire:click="vote({{ $index }}, false)" class="rounded-full px-3 py-2 text-sm font-semibold {{ ($visibleVotes[$index] ?? null) === false ? 'bg-tomato text-white' : 'border border-cream/20' }}">No</button>
                    </div>
                </li>
            @endforeach
        </ul>
        <button type="button" wire:click="finishVoting" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white">He marcado todas</button>
        <button type="button" wire:click="skip" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar y marcar no</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif ($phase === 'empty')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Caja de fantasías</p>
        <h1 class="mt-3 text-3xl font-semibold">No hay coincidencias</h1>
        <p class="mt-4 text-cream/75">Nada se juega si no hay un sí de los dos. El texto de esta sesión ya no está.</p>
        <button type="button" wire:click="finish" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Cerrar</button>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>Coincidencia</span>
        </div>
        <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Ambos dijisteis que sí</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $visibleMatch }}</p>
        </article>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
            <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
        </div>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
