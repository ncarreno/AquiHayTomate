<?php

namespace App\Livewire;

use App\Models\AccessPass;
use App\Support\PassCookie;
use App\Support\PlaySession;
use App\Support\RoomLounge;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.game')]
#[Title('Sala con código')]
class RoomLobby extends Component
{
    public string $code = '';

    public function boot(PassCookie $passCookie): void
    {
        if ($passCookie->current(request()) === null) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }
    }

    public function create(PassCookie $passCookie, PlaySession $playSession, RoomLounge $roomLounge): mixed
    {
        $pass = $passCookie->current(request());

        if (! $pass instanceof AccessPass) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        if (! $playSession->isReady($pass)) {
            return $this->redirect(route('session.consent'), navigate: false);
        }

        $key = 'room-create:'.$pass->id.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('room', 'Habéis creado demasiadas salas. Esperad un minuto.');

            return null;
        }

        RateLimiter::hit($key, 60);
        $roomLounge->create($pass, $playSession);

        return $this->redirect(route('rooms.lobby'), navigate: false);
    }

    public function join(PassCookie $passCookie, PlaySession $playSession, RoomLounge $roomLounge): mixed
    {
        $pass = $passCookie->current(request());

        if (! $pass instanceof AccessPass) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        $validated = $this->validate([
            'code' => ['required', 'string', 'min:4', 'max:8'],
        ], [
            'code.required' => 'Escribid el código de la sala.',
        ]);

        try {
            $roomLounge->join($validated['code'], $pass, $playSession);
        } catch (HttpException $exception) {
            $this->addError('code', $exception->getMessage() ?: 'Ese código no abre ninguna sala.');

            return null;
        }

        return $this->redirect(route('rooms.lobby'), navigate: false);
    }

    public function closeRoom(RoomLounge $roomLounge, PlaySession $playSession): mixed
    {
        $roomLounge->close();
        $playSession->forget();

        return $this->redirect(route('lobby'), navigate: false);
    }

    public function refreshFromRoom(): void
    {
        // Livewire re-renders from the live room state.
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        $room = app(RoomLounge::class)->current();

        if ($room === null) {
            return [];
        }

        return [
            'echo-private:rooms.'.$room->id.',.room.updated' => 'refreshFromRoom',
        ];
    }

    public function render(RoomLounge $roomLounge, PlaySession $playSession): View
    {
        $room = $roomLounge->current();

        return view('livewire.room-lobby', [
            'room' => $room,
            'seat' => $roomLounge->seat(),
            'bothPresent' => $room !== null && $roomLounge->bothPresent($room),
            'sessionReady' => $playSession->isReady(),
            'paused' => $room !== null && $roomLounge->isPaused($room),
        ]);
    }
}
