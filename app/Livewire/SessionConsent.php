<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Enums\PlayMode;
use App\Models\AccessPass;
use App\Support\PassCookie;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Antes de jugar')]
class SessionConsent extends Component
{
    public string $partnerOne = '';

    public string $partnerTwo = '';

    /** @var array<string, string> */
    public array $limits = [];

    public string $maxIntensity = '';

    public string $safeword = '';

    public string $mode = '';

    public bool $adultsConsent = false;

    public function mount(PlaySession $playSession): void
    {
        foreach (array_keys(config('game.limits', [])) as $key) {
            $this->limits[$key] = LimitChoice::Maybe->value;
        }

        $this->maxIntensity = CardIntensity::Suave->value;
        $this->mode = PlayMode::Shared->value;

        $current = $playSession->current();

        if ($current === null) {
            return;
        }

        $this->partnerOne = (string) ($current['partner_one'] ?? '');
        $this->partnerTwo = (string) ($current['partner_two'] ?? '');
        $this->limits = array_merge($this->limits, $playSession->limits());
        $this->maxIntensity = (string) ($current['max_intensity'] ?? $this->maxIntensity);
        $this->safeword = (string) ($current['safeword'] ?? '');
        $this->mode = (string) ($current['mode'] ?? $this->mode);
    }

    public function boot(PassCookie $passCookie): void
    {
        if ($passCookie->current(request()) === null) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }
    }

    public function save(PassCookie $passCookie, PlaySession $playSession): mixed
    {
        $pass = $passCookie->current(request());

        if (! $pass instanceof AccessPass) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        $limitKeys = array_keys(config('game.limits', []));

        $validated = $this->validate([
            'partnerOne' => ['nullable', 'string', 'max:40'],
            'partnerTwo' => ['nullable', 'string', 'max:40'],
            'limits' => ['required', 'array'],
            'limits.*' => ['required', Rule::enum(LimitChoice::class)],
            'maxIntensity' => ['required', Rule::enum(CardIntensity::class)],
            'safeword' => ['required', 'string', 'min:2', 'max:40'],
            'mode' => ['required', Rule::enum(PlayMode::class)],
            'adultsConsent' => ['accepted'],
        ], [
            'safeword.required' => 'Elegid una palabra de seguridad.',
            'safeword.min' => 'La palabra de seguridad debe tener al menos 2 caracteres.',
            'adultsConsent.accepted' => 'Confirmad que sois adultos y que jugáis porque ambos queréis.',
            'maxIntensity.required' => 'Elegid la intensidad máxima de esta sesión.',
            'mode.required' => 'Elegid si jugáis en un móvil o en dos.',
        ]);

        foreach ($limitKeys as $key) {
            if (! isset($validated['limits'][$key])) {
                $this->addError('limits.'.$key, 'Marcad sí, no o quizá en cada límite.');

                return null;
            }
        }

        $playSession->start($pass, [
            'partner_one' => $validated['partnerOne'] ?? null,
            'partner_two' => $validated['partnerTwo'] ?? null,
            'limits' => $validated['limits'],
            'max_intensity' => $validated['maxIntensity'],
            'safeword' => trim($validated['safeword']),
            'mode' => $validated['mode'],
        ]);

        $destination = $validated['mode'] === PlayMode::TwoDevices->value
            ? route('rooms.lobby')
            : route('lobby');

        return $this->redirect($destination, navigate: false);
    }

    public function render(): View
    {
        return view('livewire.session-consent', [
            'limitLabels' => config('game.limits', []),
            'choices' => LimitChoice::cases(),
            'intensities' => CardIntensity::cases(),
            'modes' => PlayMode::cases(),
        ]);
    }
}
