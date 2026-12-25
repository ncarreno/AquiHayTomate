<?php

namespace App\Enums;

enum PlayMode: string
{
    case Shared = 'shared';
    case TwoDevices = 'two_devices';

    public function label(): string
    {
        return match ($this) {
            self::Shared => 'Un móvil compartido',
            self::TwoDevices => 'Dos móviles',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Shared => 'Jugáis juntos en este dispositivo.',
            self::TwoDevices => 'Cada uno en su móvil. Podéis crear una sala o uniros con un código.',
        };
    }
}
