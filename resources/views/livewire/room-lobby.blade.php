<div class="flex flex-1 flex-col" wire:poll.2s>
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">A distancia</p>
    <h1 class="mt-3 text-3xl font-semibold">Sala con código</h1>
    <p class="mt-3 text-cream/70">
        Cada persona ve su pantalla. El código solo abre esta sala, no la partida de otra pareja.
        Lo íntimo vive aquí y se borra al cerrar.
    </p>

    @error('room')
        <p class="mt-4 text-sm text-tomato">{{ $message }}</p>
    @enderror

    @if ($room === null)
        <div class="mt-8 flex flex-col gap-6">
            @if ($sessionReady)
                <button type="button" wire:click="create" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">
                    Crear una sala
                </button>
            @else
                <a href="{{ route('session.consent') }}" class="rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">
                    Preparar el consentimiento
                </a>
            @endif

            <form wire:submit="join" class="flex flex-col gap-3 rounded-3xl border border-cream/10 bg-white/5 p-5">
                <label class="flex flex-col gap-2 text-sm">
                    Unirse con un código
                    <input
                        type="text"
                        wire:model="code"
                        maxlength="8"
                        class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 uppercase tracking-[0.2em] text-cream outline-none"
                        placeholder="ABC123"
                    >
                </label>
                @error('code')
                    <p class="text-sm text-tomato">{{ $message }}</p>
                @enderror
                <button type="submit" class="rounded-full border border-cream/20 px-5 py-3 font-semibold">
                    Entrar en la sala
                </button>
            </form>
        </div>
    @else
        <div class="mt-8 rounded-3xl border border-cream/10 bg-white/5 p-5">
            <p class="text-sm text-cream/60">Código de esta sala</p>
            <p class="mt-2 text-4xl font-semibold tracking-[0.3em]">{{ $room->code }}</p>
            <p class="mt-3 text-sm text-cream/70">{{ $room->status->label() }}</p>
            <p class="mt-1 text-sm text-cream/60">Estás en el móvil {{ $seat }}.</p>
        </div>

        @if (! $bothPresent)
            <p class="mt-6 text-cream/75">Pasadle este código a la otra persona. Cuando entre, podréis jugar.</p>
        @else
            <div class="mt-8 flex flex-col gap-3">
                <a href="{{ route('games.secret-challenges') }}" class="rounded-3xl border border-cream/10 bg-white/5 p-5">
                    <h2 class="text-xl font-semibold">Retos secretos</h2>
                    <p class="mt-2 text-sm text-cream/70">Uno recibe la instrucción y el otro no, hasta revelarla.</p>
                </a>
                <a href="{{ route('games.sealed-message') }}" class="rounded-3xl border border-cream/10 bg-white/5 p-5">
                    <h2 class="text-xl font-semibold">Mensaje sellado</h2>
                    <p class="mt-2 text-sm text-cream/70">Se escribe un deseo y se abre cuando ambos pulsáis.</p>
                </a>
                <a href="{{ route('games.accompanied-call') }}" class="rounded-3xl border border-cream/10 bg-white/5 p-5">
                    <h2 class="text-xl font-semibold">Videollamada acompañada</h2>
                    <p class="mt-2 text-sm text-cream/70">La app solo marca tiempos y cartas. No graba nada.</p>
                </a>
            </div>
        @endif

        <button type="button" wire:click="closeRoom" class="mt-8 rounded-full border border-cream/20 px-5 py-3 text-sm font-semibold">
            Cerrar la sala
        </button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver al lobby</a>
    @endif
</div>
