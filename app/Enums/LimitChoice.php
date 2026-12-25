<?php

namespace App\Enums;

enum LimitChoice: string
{
    case Yes = 'yes';
    case No = 'no';
    case Maybe = 'maybe';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Sí',
            self::No => 'No',
            self::Maybe => 'Quizá',
        };
    }
}
