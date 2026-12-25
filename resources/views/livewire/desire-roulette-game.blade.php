<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Ruleta de deseos</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Los sectores salen del mazo filtrado. Luego podéis editarlos solo en esta sesión.</p>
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
        <h1 class="mt-3 text-3xl font-semibold">La ruleta se ha cerrado</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}. Los sectores de esta sesión ya no están.</p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif (! $ready)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Ruleta de deseos</p>
        <h1 class="mt-3 text-3xl font-semibold">Acordad los sectores</h1>
        <p class="mt-3 text-cream/70">Editad, quitad o añadid deseos. Esto no se guarda al cerrar.</p>
        <ul class="mt-6 flex flex-col gap-3">
            @foreach ($visibleSectors as $index => $sector)
                <li class="rounded-2xl border border-cream/10 bg-white/5 p-4">
                    @if ($editingIndex === $index)
                        <input type="text" wire:model="editingText" maxlength="80" class="w-full rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
                        <button type="button" wire:click="saveSector" class="mt-3 text-sm font-semibold">Guardar</button>
                    @else
                        <p>{{ $sector }}</p>
                        <div class="mt-3 flex gap-3 text-sm">
                            <button type="button" wire:click="editSector({{ $index }})" class="rounded-full border border-cream/20 px-3 py-2">Editar</button>
                            <button type="button" wire:click="removeSector({{ $index }})" class="rounded-full border border-cream/20 px-3 py-2">Quitar</button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4 flex gap-2">
            <input type="text" wire:model="newSector" maxlength="80" placeholder="Nuevo deseo de esta sesión" class="flex-1 rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
            <button type="button" wire:click="addSector" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Añadir</button>
        </div>
        <button type="button" wire:click="confirmSectors" class="mt-6 rounded-full bg-tomato px-5 py-3 font-semibold text-white" @disabled(count($visibleSectors) < 2)>Girar con estos sectores</button>
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ count($visibleSectors) }} sectores</span>
        </div>
        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ($visibleSectors as $sector)
                <span class="rounded-full border border-cream/15 px-3 py-1 text-sm">{{ $sector }}</span>
            @endforeach
        </div>
        @if ($visibleResult)
            <article class="mt-6 flex min-h-48 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
                <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Ha salido</p>
                <p class="mt-4 text-2xl font-semibold leading-snug">{{ $visibleResult }}</p>
            </article>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
                <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
            </div>
        @else
            <button type="button" wire:click="spin" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Girar</button>
            <button type="button" wire:click="skip" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar turno</button>
        @endif
        <button type="button" wire:click="finish" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Terminar</button>
    @endif
</div>
