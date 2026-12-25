<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cambio de roles</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Quien suele llevar la iniciativa la cede. Se puede saltar, suavizar el ritmo o parar.</p>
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
        <h1 class="mt-3 text-3xl font-semibold">{{ $deckExhausted ? 'Se acabaron las propuestas' : 'Habéis cerrado el cambio de roles' }}</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif (! $rolesAllowed)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cambio de roles</p>
        <h1 class="mt-3 text-3xl font-semibold">Este juego pide el límite de roles</h1>
        <p class="mt-3 text-cream/70">Habéis marcado el juego de roles como no. Podéis volver al lobby o cambiar el consentimiento.</p>
        <a href="{{ route('lobby') }}" class="mt-8 rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">Volver al lobby</a>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif ($usualLeader === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cambio de roles</p>
        <h1 class="mt-3 text-3xl font-semibold">¿Quién suele llevar la iniciativa?</h1>
        <p class="mt-3 text-cream/70">Esa persona la cede en esta ronda. Nadie tiene que aceptar una propuesta.</p>
        <div class="mt-8 flex flex-col gap-3">
            <button type="button" wire:click="chooseUsualLeader(1)" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">{{ $usualLeaderLabel }} suele proponer</button>
            <button type="button" wire:click="chooseUsualLeader(2)" class="rounded-full border border-cream/20 px-5 py-3 font-semibold">La otra persona suele proponer</button>
        </div>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif (! $consentAsked)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cambio de roles</p>
        <h1 class="mt-3 text-3xl font-semibold">¿Cedéis la iniciativa?</h1>
        <p class="mt-3 text-cream/70">{{ $usualLeaderLabel }} suele proponer. En esta ronda propone la otra persona. Cualquiera puede saltar o parar.</p>
        <button type="button" wire:click="acceptSwap" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Sí, cedemos la iniciativa</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Mejor no</button>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Ahora propone {{ $turnLabel }}</span>
            <span>{{ $remainingCount }} restantes</span>
        </div>
        <p class="mt-3 text-sm text-cream/60">{{ $usualLeaderLabel }} ha cedido la iniciativa.</p>
        <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Propuesta</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
        </article>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
            <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
        </div>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
