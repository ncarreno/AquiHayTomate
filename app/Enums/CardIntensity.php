<?php

namespace App\Enums;

enum CardIntensity: string
{
    case Suave = 'suave';
    case Medio = 'medio';
    case Intenso = 'intenso';

    public function label(): string
    {
        return match ($this) {
            self::Suave => 'Suave',
            self::Medio => 'Medio',
            self::Intenso => 'Intenso',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Suave => 'Caricias, miradas y complicidad.',
            self::Medio => 'Más juego, más piel, más intención.',
            self::Intenso => 'Retos atrevidos para cuando ya hay fuego.',
        };
    }
}
