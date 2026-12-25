<?php

namespace App\Livewire\Concerns;

use App\Models\AccessPass;
use App\Support\PassCookie;
use App\Support\PlaySession;
use Livewire\Attributes\On;

trait RequiresPlayableSession
{
    public function bootRequiresPlayableSession(PassCookie $passCookie, PlaySession $playSession): void
    {
        $pass = $passCookie->current(request());

        if ($pass === null) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        if (! $playSession->isReady($pass)) {
            abort(403, 'Completad el consentimiento antes de jugar.');
        }
    }

    #[On('play-session-updated')]
    public function refreshFromSession(): void
    {
        if (method_exists($this, 'syncTimerWithSession')) {
            $this->syncTimerWithSession();
        }
    }

    protected function sessionBlocksPlay(PlaySession $playSession): bool
    {
        $pass = request()->attributes->get('access_pass');

        if (! $pass instanceof AccessPass) {
            $pass = app(PassCookie::class)->current(request());
        }

        return $playSession->isPaused($pass) || $playSession->isDiscrete($pass);
    }
}
