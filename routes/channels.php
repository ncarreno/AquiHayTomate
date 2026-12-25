<?php

use App\Models\Room;
use App\Support\RoomMember;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('rooms.{roomId}', function (mixed $user, int $roomId): bool {
    $room = Room::query()->find($roomId);

    return $user instanceof RoomMember
        && $room !== null
        && $user->roomId === $room->id
        && $room->isOpen();
}, ['guards' => ['room']]);
