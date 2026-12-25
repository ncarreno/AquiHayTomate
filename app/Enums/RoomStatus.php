<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Waiting = 'waiting';
    case Playing = 'playing';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Esperando a la otra persona',
            self::Playing => 'En juego',
            self::Closed => 'Cerrada',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Closed;
    }
}
