<div class="flex flex-1 flex-col" data-game-stage>
    @if ($discrete)
        {{-- El modo discreto oculta por completo el contenido de juego. --}}
    @elseif ($paused)
        <p class="sr-only">La partida está en pausa.</p>
        <p class="mt-4 text-sm text-cream/70">Palabra de seguridad: <span class="font-semibold text-cream">{{ $safeword }}</span>. Podéis parar ahora.</p>
        <button type="button" wire:click="stopNow" class="mt-4 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Parar ahora</button>
    @elseif ($intensity === null)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Órdenes suaves</p>
        <h1 class="mt-3 text-3xl font-semibold">Elegid la intensidad</h1>
        <p class="mt-3 text-cream/70">Líder y quien sigue, siempre con palabra de seguridad. Se puede parar en cualquier momento.</p>
        <p class="mt-4 rounded-2xl border border-cream/10 bg-white/5 px-4 py-3 text-sm">Palabra de seguridad: <span class="font-semibold">{{ $safeword }}</span></p>
        <div class="mt-8 flex flex-col gap-3">
            @foreach ($levels as $level)
                <button type="button" wire:click="start('{{ $level->value }}')" class="rounded-3xl border border-cream/10 bg-white/5 p-5 text-left">
                    <span class="text-xl font-semibold">{{ $level->label() }}</span>
                    <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                </button>
            @endforeach
        </div>
        <button type="button" wire:click="stopNow" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Parar ahora</button>
    @elseif ($finished)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Fin de la partida</p>
        <h1 class="mt-3 text-3xl font-semibold">{{ $deckExhausted ? 'Se acabaron las órdenes' : 'Habéis parado las órdenes suaves' }}</h1>
        <p class="mt-4 text-cream/75">Completasteis {{ $completedCount }} y saltasteis {{ $skippedCount }}.</p>
        <p class="mt-3 text-sm text-cream/70">Palabra de seguridad: <span class="font-semibold text-cream">{{ $safeword }}</span></p>
        <button type="button" wire:click="resetGame" class="mt-8 rounded-full bg-tomato px-5 py-3 font-semibold text-white">Otra ronda</button>
        <a href="{{ route('lobby') }}" class="mt-3 text-center text-sm text-cream/60 underline-offset-4 hover:underline">Volver</a>
    @elseif (! $ordersAllowed)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Órdenes suaves</p>
        <h1 class="mt-3 text-3xl font-semibold">Este juego pide el límite de órdenes</h1>
        <p class="mt-3 text-cream/70">Habéis marcado las órdenes suaves como no. Palabra de seguridad: <span class="font-semibold">{{ $safeword }}</span>.</p>
        <a href="{{ route('lobby') }}" class="mt-8 rounded-full bg-tomato px-5 py-3 text-center font-semibold text-white">Volver al lobby</a>
        <button type="button" wire:click="stopNow" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Parar ahora</button>
    @elseif (! $consentAsked)
        <p class="text-sm uppercase tracking-[0.2em] text-tomato">Órdenes suaves</p>
        <h1 class="mt-3 text-3xl font-semibold">¿Quién propone las órdenes?</h1>
        <p class="mt-3 text-cream/70">Quien sigue puede saltar o decir la palabra de seguridad. El juego para al momento.</p>
        <p class="mt-4 rounded-2xl border border-tomato/40 bg-tomato/10 px-4 py-3 text-sm">Palabra de seguridad: <span class="font-semibold">{{ $safeword }}</span></p>
        <div class="mt-8 flex flex-col gap-3">
            <button type="button" wire:click="chooseLeader(1)" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">{{ $leaderLabel }} propone</button>
            <button type="button" wire:click="chooseLeader(2)" class="rounded-full border border-cream/20 px-5 py-3 font-semibold">La otra persona propone</button>
        </div>
        <button type="button" wire:click="stopNow" class="mt-3 rounded-full border border-cream/20 px-4 py-3 text-sm font-semibold">Parar ahora</button>
    @else
        <div class="flex items-center justify-between text-sm text-cream/60">
            <span>Turno de {{ $turnLabel }}</span>
            <span>{{ $remainingCount }} restantes</span>
        </div>
        <p class="mt-4 rounded-2xl border border-tomato/40 bg-tomato/10 px-4 py-3 text-sm">
            Palabra de seguridad: <span class="font-semibold">{{ $safeword }}</span>. Decidla y el juego para.
        </p>
        <p class="mt-3 text-sm text-cream/60">{{ $leaderLabel }} propone. {{ $followerLabel }} puede saltar o parar.</p>
        <article class="mt-6 flex min-h-56 flex-col justify-center rounded-[2rem] bg-cream px-6 py-8 text-ink shadow-xl">
            <p class="text-sm uppercase tracking-[0.2em] text-tomato-dark">Orden suave</p>
            <p class="mt-4 text-2xl font-semibold leading-snug">{{ $prompt?->body }}</p>
        </article>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" wire:click="skip" class="rounded-full border border-cream/20 px-4 py-3 font-semibold">Saltar</button>
            <button type="button" wire:click="complete" class="rounded-full bg-tomato px-4 py-3 font-semibold text-white">Hecho</button>
        </div>
        <button type="button" wire:click="stopNow" class="mt-3 rounded-full bg-tomato px-4 py-3 font-semibold text-white">Parar ahora</button>
    @endif
</div>
