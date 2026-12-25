<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Verdad o reto</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Cada turno elige verdad o reto. Cualquiera puede saltar o parar.</p>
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
        <h1 class="mt-3 text-3xl font-semibold">Se acabó verdad o reto</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif ($prompt)
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ $remainingTruths }} verdades · {{ $remainingDares }} retos</span>
        </div>
        <article class="mt-6 flex min-h-72 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">{{ $choice === 'reto' ? 'Reto' : 'Verdad' }}</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $prompt->body }}</p>
        </article>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
            <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
        </div>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ $remainingTruths }} verdades · {{ $remainingDares }} retos</span>
        </div>
        <h1 class="mt-6 text-3xl font-semibold">¿Verdad o reto?</h1>
        <p class="mt-3 text-cream/70">Elegid con libertad. Saltar también pasa el turno.</p>
        <div class="mt-8 grid grid-cols-2 gap-3">
            <button type="button" wire:click="choose('verdad')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left {{ $remainingTruths === 0 ? 'opacity-40' : '' }}" @disabled($remainingTruths === 0)>
                <span class="text-xl font-semibold">Verdad</span>
            </button>
            <button type="button" wire:click="choose('reto')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left {{ $remainingDares === 0 ? 'opacity-40' : '' }}" @disabled($remainingDares === 0)>
                <span class="text-xl font-semibold">Reto</span>
            </button>
        </div>
        <button type="button" wire:click="skip" class="mt-6 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar turno</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
