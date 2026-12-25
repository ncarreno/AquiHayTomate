<?php

namespace App\Support;

class AdultContentPolicy
{
    /**
     * @var list<string>
     */
    private array $blockedNeedles = [
        'menor de edad',
        'menores de edad',
        'menor de 18',
        'niña',
        'niño',
        'adolescente',
        'infantil',
        'underage',
        'child porn',
        'sin consentimiento',
        'sin su consentimiento',
        'aunque no quiera',
        'aunque diga que no',
        'violar',
        'violación',
        'violacion',
        'drogar',
        'drogada',
        'drogado',
        'inconsciente',
        'dormida a la fuerza',
        'violencia real',
        'hacer daño de verdad',
        'no ficción violenta',
    ];

    public function allows(string $text): bool
    {
        return $this->violation($text) === null;
    }

    public function violation(string $text): ?string
    {
        $normalized = mb_strtolower($text);

        foreach ($this->blockedNeedles as $needle) {
            if (str_contains($normalized, $needle)) {
                return 'El texto incluye un tema no permitido: menores, no consentimiento, violencia real o contenido ilegal.';
            }
        }

        return null;
    }
}
