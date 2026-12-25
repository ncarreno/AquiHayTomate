<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Room $room) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('rooms.'.$this->room->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'room.updated';
    }

    /**
     * Intimate play details stay in the live cache, never in the broadcast payload.
     *
     * @return array{room_id: int, status: string}
     */
    public function broadcastWith(): array
    {
        return [
            'room_id' => $this->room->id,
            'status' => $this->room->status->value,
        ];
    }
}
