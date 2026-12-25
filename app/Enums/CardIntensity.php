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

    public function rank(): int
    {
        return match ($this) {
            self::Suave => 1,
            self::Medio => 2,
            self::Intenso => 3,
        };
    }

    public function isAllowedBy(self $maximum): bool
    {
        return $this->rank() <= $maximum->rank();
    }

    /**
     * @return list<self>
     */
    public static function upTo(self $maximum): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $level): bool => $level->isAllowedBy($maximum),
        ));
    }
}
