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
            self::TwoDevices => 'Cada uno en su móvil. Las salas con código llegarán más adelante; mientras tanto podéis seguir en este dispositivo.',
        };
    }
}
