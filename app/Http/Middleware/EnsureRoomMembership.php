<?php

namespace App\Http\Middleware;

use App\Support\PlaySession;
use App\Support\RoomLounge;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoomMembership
{
    public function __construct(
        private RoomLounge $roomLounge,
        private PlaySession $playSession,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $room = $this->roomLounge->current();

        if ($room !== null && $room->isOpen()) {
            $this->roomLounge->hydratePlaySession($this->playSession);

            return $next($request);
        }

        if ($request->expectsJson() || $request->is('livewire/*') || $request->is('livewire-*')) {
            abort(403, 'Entrad en una sala con código para jugar en dos móviles.');
        }

        return redirect()->route('rooms.lobby');
    }
}
