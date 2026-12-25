<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
    @elseif ($deckSlug === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Cartas de Tomate</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid un mazo</h1>
        <p class="mt-3 text-cream/70">El clásico y los mazos temáticos respetan la intensidad máxima y los límites de esta sesión.</p>

        <div class="mt-8 flex flex-col gap-3">
            @foreach ($decks as $availableDeck)
                <button
                    type="button"
                    wire:click="chooseDeck('{{ $availableDeck->slug }}')"
                    class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left"
                >
                    <span class="text-xl font-semibold">{{ $availableDeck->name }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $availableDeck->description }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">{{ $deck?->name ?? 'Cartas de Tomate' }}</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Cualquiera puede saltar, suavizar o parar una carta. El consentimiento manda.</p>

        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button
                    type="button"
                    wire:click="start('{{ $level->value }}')"
                    class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left"
                >
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
        <button type="button" wire:click="backToDecks" class="mt-6 text-center text-sm text-cream/60 underline-offset-4 hover:underline">
            Elegir otro mazo
        </button>
    @elseif ($finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin del mazo</p>
        <h1 class="mt-3 text-3xl font-semibold">Se acabaron las cartas</h1>
        <p class="mt-4 text-cream/75">
            Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}.
        </p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">
            Elegir otro mazo
        </button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>{{ $deck?->name }} · {{ $prompt?->intensity->label() ?? \App\Enums\CardIntensity::from($intensity)->label() }}</span>
            <span>{{ $remainingCount }} restantes</span>
        </div>

        <article class="mt-6 flex min-h-72 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Carta</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
        </article>

        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">
                Saltar
            </button>
            <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">
                Hecha
            </button>
        </div>
        @if ($canSoften)
            <button type="button" wire:click="soften" class="mt-3 rounded-full border border-cream/20 px-4 py-3 font-semibold">
                Suavizar
            </button>
        @endif
    @endif
</div>
