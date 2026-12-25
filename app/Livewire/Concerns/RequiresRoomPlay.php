<?php

namespace App\Livewire\Concerns;

use App\Models\Room;
use App\Support\PlaySession;
use App\Support\RoomLounge;
use Livewire\Attributes\On;

trait RequiresRoomPlay
{
    use RequiresPlayableSession;

    public int $roomId = 0;

    public int $seat = 1;

    public function bootRequiresRoomPlay(RoomLounge $roomLounge, PlaySession $playSession): void
    {
        $room = $roomLounge->current();

        if ($room === null || ! $room->isOpen()) {
            abort(403, 'Entrad en una sala con código para jugar en dos móviles.');
        }

        $seat = $roomLounge->seat();

        if ($seat === null) {
            abort(403, 'Entrad en una sala con código para jugar en dos móviles.');
        }

        $this->roomId = $room->id;
        $this->seat = $seat;
        $roomLounge->hydratePlaySession($playSession);
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        if ($this->roomId === 0) {
            return [];
        }

        return [
            'echo-private:rooms.'.$this->roomId.',.room.updated' => 'refreshFromRoom',
        ];
    }

    #[On('play-session-updated')]
    public function refreshFromSession(): void
    {
        $this->refreshFromRoom();
    }

    public function refreshFromRoom(): void
    {
        if (method_exists($this, 'syncFromRoom')) {
            $this->syncFromRoom();
        }
    }

    protected function currentRoom(RoomLounge $roomLounge): Room
    {
        $room = $roomLounge->current();

        if ($room === null || $room->id !== $this->roomId || ! $room->isOpen()) {
            abort(403, 'Esta sala ya no está abierta.');
        }

        return $room;
    }

    protected function roomBlocksPlay(PlaySession $playSession, RoomLounge $roomLounge, Room $room): bool
    {
        if ($this->sessionBlocksPlay($playSession) || $playSession->isDiscrete()) {
            return true;
        }

        $state = $roomLounge->liveState($room);

        return (bool) ($state['paused'] ?? false);
    }
}
