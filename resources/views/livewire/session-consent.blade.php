<div class="flex flex-1 flex-col">
    <p class="text-sm uppercase tracking-[0.2em] text-tomato">Antes de jugar</p>
    <h1 class="mt-3 text-3xl font-semibold">Consentimiento de esta sesión</h1>
    <p class="mt-3 text-cream/70">
        Solo se juega lo que ambos aceptáis. Cualquier carta o reto se puede saltar, suavizar o parar.
        Lo que marquéis aquí vive en esta sesión y no se guarda como historial.
    </p>

    <form wire:submit="save" class="mt-8 flex flex-col gap-6">
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="flex flex-col gap-2 text-sm">
                Nombre o apodo (opcional)
                <input
                    type="text"
                    wire:model="partnerOne"
                    maxlength="40"
                    class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none"
                    placeholder="Persona 1"
                >
            </label>
            <label class="flex flex-col gap-2 text-sm">
                Nombre o apodo (opcional)
                <input
                    type="text"
                    wire:model="partnerTwo"
                    maxlength="40"
                    class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none"
                    placeholder="Persona 2"
                >
            </label>
        </div>

        <fieldset class="flex flex-col gap-3">
            <legend class="text-lg font-semibold">Límites de esta noche</legend>
            <p class="text-sm text-cream/60">Marcad sí, no o quizá. Lo marcado como no no se propone.</p>
            @foreach ($limitLabels as $key => $label)
                <div class="rounded-2xl border border-cream/10 bg-white/5 p-4">
                    <p class="text-sm font-medium">{{ $label }}</p>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach ($choices as $choice)
                            <label class="flex cursor-pointer items-center justify-center rounded-full border px-3 py-2 text-sm {{ ($limits[$key] ?? '') === $choice->value ? 'border-tomato bg-tomato/20' : 'border-cream/15' }}">
                                <input
                                    type="radio"
                                    class="sr-only"
                                    wire:model.live="limits.{{ $key }}"
                                    value="{{ $choice->value }}"
                                >
                                {{ $choice->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('limits.'.$key)
                        <p class="mt-2 text-sm text-tomato">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </fieldset>

        <fieldset class="flex flex-col gap-3">
            <legend class="text-lg font-semibold">Intensidad máxima</legend>
            @foreach ($intensities as $level)
                <label class="flex cursor-pointer items-start gap-3 rounded-3xl border p-4 {{ $maxIntensity === $level->value ? 'border-tomato bg-tomato/10' : 'border-cream/10 bg-white/5' }}">
                    <input type="radio" class="mt-1" wire:model.live="maxIntensity" value="{{ $level->value }}">
                    <span>
                        <span class="block font-semibold">{{ $level->label() }}</span>
                        <span class="mt-1 block text-sm text-cream/70">{{ $level->description() }}</span>
                    </span>
                </label>
            @endforeach
            @error('maxIntensity')
                <p class="text-sm text-tomato">{{ $message }}</p>
            @enderror
        </fieldset>

        <label class="flex flex-col gap-2 text-sm">
            Palabra de seguridad
            <input
                type="text"
                wire:model="safeword"
                maxlength="40"
                class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none"
                placeholder="Una palabra para parar al momento"
            >
            <span class="text-cream/60">Si alguien la dice, la partida se detiene. Estará visible mientras jugáis.</span>
        </label>
        @error('safeword')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror

        <fieldset class="flex flex-col gap-3">
            <legend class="text-lg font-semibold">Cómo jugáis</legend>
            @foreach ($modes as $playMode)
                <label class="flex cursor-pointer items-start gap-3 rounded-3xl border p-4 {{ $mode === $playMode->value ? 'border-tomato bg-tomato/10' : 'border-cream/10 bg-white/5' }}">
                    <input type="radio" class="mt-1" wire:model.live="mode" value="{{ $playMode->value }}">
                    <span>
                        <span class="block font-semibold">{{ $playMode->label() }}</span>
                        <span class="mt-1 block text-sm text-cream/70">{{ $playMode->description() }}</span>
                    </span>
                </label>
            @endforeach
            @error('mode')
                <p class="text-sm text-tomato">{{ $message }}</p>
            @enderror
        </fieldset>

        <label class="flex items-start gap-3 rounded-2xl border border-cream/10 bg-white/5 p-4 text-sm">
            <input type="checkbox" wire:model="adultsConsent" class="mt-1">
            <span>Confirmamos que somos adultos y que jugamos porque ambos queremos. Nadie está obligado a seguir.</span>
        </label>
        @error('adultsConsent')
            <p class="text-sm text-tomato">{{ $message }}</p>
        @enderror

        <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">
            Empezar la sesión
        </button>
    </form>
</div>
