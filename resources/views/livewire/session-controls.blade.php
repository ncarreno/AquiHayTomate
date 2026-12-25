<div @if ($inRoom ?? false) wire:poll.2s @endif>
    @if ($discrete)
        <div class="fixed inset-0 z-50 flex flex-col bg-[#f4f1ea] px-5 py-8 text-[#2b2b2b]" data-discrete-screen role="dialog" aria-modal="true" aria-label="Notas">
            <p class="text-xs uppercase tracking-[0.2em] text-[#8a8178]">Notas</p>
            <h1 class="mt-3 text-2xl font-semibold">Lista de la compra</h1>
            <p class="mt-2 text-sm text-[#6b645c]">{{ now()->format('H:i') }} · Hoy</p>
            <ul class="mt-8 flex flex-col gap-3 text-base">
                <li class="rounded-2xl bg-white px-4 py-3 shadow-sm">Pan</li>
                <li class="rounded-2xl bg-white px-4 py-3 shadow-sm">Tomates</li>
                <li class="rounded-2xl bg-white px-4 py-3 shadow-sm">Leche</li>
                <li class="rounded-2xl bg-white px-4 py-3 shadow-sm">Café</li>
            </ul>
            <button
                type="button"
                wire:click="reveal"
                class="mt-auto self-start text-sm text-[#8a8178]"
            >
                Listo
            </button>
        </div>
    @else
        <header class="mb-8 flex items-center justify-between gap-4">
            <a href="{{ route('lobby') }}" class="flex items-center gap-2 text-sm font-semibold tracking-wide">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-tomato text-base">●</span>
                {{ config('app.name') }}
            </a>
            <span class="rounded-full border border-cream/15 px-3 py-1 text-xs text-cream/70">+18</span>
        </header>

        <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-cream/10 bg-white/5 px-4 py-3">
            <div>
                <p class="text-[11px] uppercase tracking-[0.18em] text-cream/50">Palabra de seguridad</p>
                <p class="text-sm font-semibold">{{ $safeword }}</p>
                @if ($partnerOne || $partnerTwo)
                    <p class="mt-1 text-xs text-cream/50">
                        {{ collect([$partnerOne, $partnerTwo])->filter()->join(' y ') }}
                    </p>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    wire:click="pause"
                    class="rounded-full border border-cream/20 px-3 py-2 text-xs font-semibold"
                >
                    Pausa
                </button>
                <button
                    type="button"
                    wire:click="hide"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-cream/30 text-sm text-cream/80"
                    aria-label="Pantalla discreta"
                    title="Pantalla discreta"
                >
                    ○
                </button>
            </div>
        </div>

        @if ($paused)
            <div class="fixed inset-0 z-40 flex items-center justify-center bg-ink px-5" data-pause-screen role="dialog" aria-modal="true" aria-label="Pausa">
                <div class="w-full max-w-lg rounded-[2rem] border border-cream/10 bg-white/5 p-6">
                    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Pausa</p>
                    <h2 class="mt-3 text-2xl font-semibold">La partida está en pausa</h2>
                    <p class="mt-3 text-cream/70">
                        Palabra de seguridad: <span class="font-semibold text-cream">{{ $safeword }}</span>.
                        Nadie tiene que seguir si no quiere.
                    </p>
                    <button
                        type="button"
                        wire:click="resume"
                        class="mt-6 w-full rounded-full bg-tomato px-5 py-3 font-semibold text-white"
                    >
                        Seguir
                    </button>
                    <form method="POST" action="{{ route('session.destroy') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full rounded-full border border-cream/20 px-5 py-3 text-sm">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
