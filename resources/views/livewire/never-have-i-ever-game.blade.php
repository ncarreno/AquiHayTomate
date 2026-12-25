<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Yo nunca</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Por turnos. Si alguien dice yo sí, elige mini-reto, sorbo o beso. Las respuestas no se guardan.</p>
        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button type="button" wire:click="start('{{ $level->value }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">{{ $remainingCount === 0 ? 'Fin del mazo' : 'Fin de la partida' }}</p>
        <h1 class="mt-3 text-3xl font-semibold">{{ $remainingCount === 0 ? 'Se acabaron las frases' : 'Habéis cerrado Yo nunca' }}</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ $remainingCount }} restantes</span>
        </div>
        <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Yo nunca</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
        </article>

        @if ($answer === null)
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" wire:click="answerNever" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Yo nunca</button>
                <button type="button" wire:click="answerYes" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Yo sí</button>
            </div>
        @elseif ($answer === 'si' && $consequence === null)
            <p class="mt-6 text-cream/75">Quien dijo yo sí elige cómo seguir.</p>
            <div class="mt-4 flex flex-col gap-3">
                <button type="button" wire:click="chooseConsequence('mini-reto')" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Mini-reto</button>
                <button type="button" wire:click="chooseConsequence('sorbo')" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Un sorbo</button>
                @if ($kissesAllowed)
                    <button type="button" wire:click="chooseConsequence('beso')" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Un beso</button>
                @endif
            </div>
        @elseif ($answer === 'si')
            <article class="mt-6 rounded-[2rem] border border-cream/10 bg-white/5 px-6 py-6">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato">Consecuencia</p>
                @if ($consequence === 'mini-reto')
                    <p class="mt-3 text-xl font-semibold">{{ $miniDare?->body ?? 'Inventad un mini-reto suave y reversible.' }}</p>
                @elseif ($consequence === 'sorbo')
                    <p class="mt-3 text-xl font-semibold">Un sorbo de lo que tengáis a mano. También vale agua.</p>
                @else
                    <p class="mt-3 text-xl font-semibold">Un beso, solo si ambos queréis.</p>
                @endif
            </article>
            <button type="button" wire:click="completeConsequence" class="mt-6 rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
        @endif

        <button type="button" wire:click="skip" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
