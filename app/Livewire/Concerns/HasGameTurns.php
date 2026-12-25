<?php

namespace App\Livewire\Concerns;

use App\Support\PlaySession;

trait HasGameTurns
{
    public int $currentTurn = 1;

    public function turnLabel(PlaySession $playSession): string
    {
        $name = $this->currentTurn === 1
            ? $playSession->partnerOne()
            : $playSession->partnerTwo();

        return $name ?: 'Persona '.$this->currentTurn;
    }

    protected function advanceTurn(): void
    {
        $this->currentTurn = $this->currentTurn === 1 ? 2 : 1;
    }

    protected function resetTurns(): void
    {
        $this->currentTurn = 1;
    }
}
