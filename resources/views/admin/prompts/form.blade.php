<form method="POST" action="{{ $action }}" class="mt-8 flex flex-col gap-4">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <label class="flex flex-col gap-2 text-sm">
        Intensidad
        <select name="intensity" class="rounded-2xl border border-cream/15 bg-ink px-4 py-3 text-cream outline-none">
            @foreach ($intensities as $intensity)
                <option value="{{ $intensity->value }}" @selected(old('intensity', $prompt?->intensity?->value) === $intensity->value)>{{ $intensity->label() }}</option>
            @endforeach
        </select>
    </label>
    @error('intensity') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

    <label class="flex flex-col gap-2 text-sm">
        Texto
        <textarea name="body" rows="5" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">{{ old('body', $prompt?->body) }}</textarea>
    </label>
    @error('body') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

    <fieldset class="flex flex-col gap-2 text-sm">
        <legend>Límites</legend>
        @foreach ($limits as $slug => $label)
            <label class="flex items-center gap-3">
                <input type="checkbox" name="limit_tags[]" value="{{ $slug }}" @checked(in_array($slug, old('limit_tags', $prompt?->limit_tags ?? []), true))>
                {{ $label }}
            </label>
        @endforeach
    </fieldset>
    @error('limit_tags.*') <p class="text-sm text-tomato">{{ $message }}</p> @enderror

    <label class="flex flex-col gap-2 text-sm">
        Orden
        <input type="number" name="sort_order" value="{{ old('sort_order', $prompt?->sort_order ?? 1) }}" class="rounded-2xl border border-cream/15 bg-white/5 px-4 py-3 text-cream outline-none">
    </label>

    <label class="flex items-center gap-3 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $prompt?->is_active ?? true))>
        Carta activa
    </label>

    <button type="submit" class="rounded-full bg-tomato px-5 py-3 font-semibold text-white">Guardar carta</button>
</form>
