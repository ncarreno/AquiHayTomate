<?php

namespace App\Livewire;

use App\Support\PassCookie;
use App\Support\PlaySession;
use App\Support\RoomLounge;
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

    public function pause(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $playSession->pause();
        $room = $roomLounge->current();

        if ($room !== null) {
            $roomLounge->pause($room);
        }

        $this->dispatch('play-session-updated');
    }

    public function resume(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $playSession->resume();
        $room = $roomLounge->current();

        if ($room !== null) {
            $roomLounge->resume($room);
        }

        $this->dispatch('play-session-updated');
    }

    public function hide(PlaySession $playSession): void
    {
        $playSession->hide();
        $this->dispatch('play-session-updated');
        $this->js("window.__gameTitle = document.title; document.title = 'Notas'");
    }

    public function reveal(PlaySession $playSession): void
    {
        $playSession->reveal();
        $this->dispatch('play-session-updated');
        $this->js('document.title = window.__gameTitle || document.title');
    }

    public function render(PlaySession $playSession, RoomLounge $roomLounge): View
    {
        $room = $roomLounge->current();

        return view('livewire.session-controls', [
            'safeword' => $playSession->safeword(),
            'paused' => $playSession->isPaused() || ($room !== null && $roomLounge->isPaused($room)),
            'discrete' => $playSession->isDiscrete(),
            'partnerOne' => $playSession->partnerOne(),
            'partnerTwo' => $playSession->partnerTwo(),
            'inRoom' => $room !== null,
        ]);
    }
}
