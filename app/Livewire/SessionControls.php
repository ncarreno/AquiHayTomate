<?php

namespace App\Livewire;

use App\Support\PassCookie;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class SessionControls extends Component
{
    public function boot(PassCookie $passCookie, PlaySession $playSession): void
    {
        $pass = $passCookie->current(request());

        if ($pass === null) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        if (! $playSession->isReady($pass)) {
            abort(403, 'Completad el consentimiento antes de jugar.');
        }
    }

    public function pause(PlaySession $playSession): void
    {
        $playSession->pause();
        $this->dispatch('play-session-updated');
    }

    public function resume(PlaySession $playSession): void
    {
        $playSession->resume();
        $this->dispatch('play-session-updated');
    }

    public function hide(PlaySession $playSession): void
    {
        $playSession->hide();
        $this->dispatch('play-session-updated');
        $this->js("document.title = 'Notas'; document.querySelector('header')?.setAttribute('inert', ''); document.querySelector('header')?.setAttribute('aria-hidden', 'true');");
    }

    public function reveal(PlaySession $playSession): void
    {
        $playSession->reveal();
        $this->dispatch('play-session-updated');
        $this->js("document.title = 'Cartas de Tomate'; document.querySelector('header')?.removeAttribute('inert'); document.querySelector('header')?.removeAttribute('aria-hidden');");
    }

    public function render(PlaySession $playSession): View
    {
        return view('livewire.session-controls', [
            'safeword' => $playSession->safeword(),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'partnerOne' => $playSession->partnerOne(),
            'partnerTwo' => $playSession->partnerTwo(),
        ]);
    }
}
