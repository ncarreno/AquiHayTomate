<div class="flex flex-1 flex-col" data-game-stage wire:poll.2s>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif (! $bothPresent)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Mensaje sellado</p>
        <h1 class="mt-3 text-3xl font-semibold">Falta la otra persona</h1>
        <a href="{{ route('rooms.lobby') }}" class="mt-8 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver a la sala</a>
    @elseif ($finished || $phase === 'finished')
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin de la partida</p>
        <h1 class="mt-3 text-3xl font-semibold">Los mensajes se han borrado</h1>
        <p class="mt-4 text-cream/75">Abristeis {{ $completedCount }} mensajes. El texto de esta sesión ya no está.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('rooms.lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver a la sala</a>
    @elseif ($opened)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Mensaje sellado</p>
        <h1 class="mt-3 text-3xl font-semibold">Los dos habéis abierto</h1>
        <article class="mt-6 rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Persona 1</p>
            <p class="mt-2 text-xl font-semibold">{{ $visibleOne }}</p>
            <p class="mt-6 text-sm uppercase tracking-[0.2em] text-tomato-dark">Persona 2</p>
            <p class="mt-2 text-xl font-semibold">{{ $visibleTwo }}</p>
        </article>
        <button type="button" wire:click="nextRound" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otro mensaje</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif ($bothReady)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Mensaje sellado</p>
        <h1 class="mt-3 text-3xl font-semibold">Los dos mensajes están sellados</h1>
        <p class="mt-3 text-cream/70">Se abren cuando ambos pulsáis. Nadie ve el texto del otro hasta entonces.</p>
        @if ($myOpen)
            <p class="mt-6 text-cream/75">Has pulsado abrir. Falta la otra persona.</p>
        @else
            <button type="button" wire:click="open" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Abrir juntos</button>
        @endif
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @elseif ($myReady)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Mensaje sellado</p>
        <h1 class="mt-3 text-3xl font-semibold">Tu mensaje está sellado</h1>
        <p class="mt-3 text-cream/70">Esperad a que la otra persona selle el suyo.</p>
        <button type="button" wire:click="finish" class="mt-8 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @else
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Mensaje sellado</p>
        <h1 class="mt-3 text-3xl font-semibold">Escribe tu deseo</h1>
        <p class="mt-3 text-cream/70">Solo se abre cuando los dos pulsáis. El texto no se guarda al cerrar.</p>
        <input type="text" wire:model="draft" maxlength="140" placeholder="Un deseo de esta sesión" class="mt-6 rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
        @error('draft')
            <p class="mt-2 text-sm text-tomato">{{ $message }}</p>
        @enderror
        <button type="button" wire:click="seal" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Sellar mensaje</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
