<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Livewire\Concerns\HasGameTurns;
use App\Livewire\Concerns\RequiresPlayableSession;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Dados de Tomate')]
class TomatoDiceGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $actionPromptId = null;

    public ?int $zonePromptId = null;

    public ?int $durationPromptId = null;

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public bool $emptyRoll = false;

    public function start(string $intensity, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();
        $game = $deckEngine->gameBySlug(DeckEngine::TOMATO_DICE_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $this->intensity = $level->value;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->resetTurns();
        $this->rollDice($playSession, $deckEngine);
    }

    public function roll(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->rollDice($playSession, $deckEngine);
        $this->advanceTurn();
    }

    public function complete(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->actionPromptId === null) {
            return;
        }

        $this->completedCount++;
        $this->rollDice($playSession, $deckEngine);
        $this->advanceTurn();
    }

    public function skip(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->rollDice($playSession, $deckEngine);
        $this->advanceTurn();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->finished = true;
        $this->clearRoll();
    }

    public function resetGame(): void
    {
        $this->reset([
            'intensity',
            'actionPromptId',
            'zonePromptId',
            'durationPromptId',
            'completedCount',
            'skippedCount',
            'finished',
            'emptyRoll',
        ]);
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        return view('livewire.tomato-dice-game', [
            'action' => $blocked ? null : $this->prompt($this->actionPromptId),
            'zone' => $blocked ? null : $this->prompt($this->zonePromptId),
            'duration' => $blocked ? null : $this->prompt($this->durationPromptId),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
        ]);
    }

    private function rollDice(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        $level = CardIntensity::tryFrom((string) $this->intensity);
        $game = $deckEngine->gameBySlug(DeckEngine::TOMATO_DICE_SLUG);

        if ($level === null || $game === null) {
            $this->clearRoll();
            $this->emptyRoll = true;

            return;
        }

        $action = $this->drawFromDeck($deckEngine, $game->id, 'accion', $level, $playSession);
        $zone = $this->drawFromDeck($deckEngine, $game->id, 'zona', $level, $playSession);
        $duration = $this->drawFromDeck($deckEngine, $game->id, 'duracion', $level, $playSession);

        if ($action === null || $zone === null || $duration === null) {
            $this->clearRoll();
            $this->emptyRoll = true;
            $this->finished = true;

            return;
        }

        $this->actionPromptId = $action->id;
        $this->zonePromptId = $zone->id;
        $this->durationPromptId = $duration->id;
        $this->emptyRoll = false;
        $this->finished = false;
    }

    private function drawFromDeck(
        DeckEngine $deckEngine,
        int $gameId,
        string $deckSlug,
        CardIntensity $level,
        PlaySession $playSession,
    ): ?Prompt {
        $game = $deckEngine->gameBySlug(DeckEngine::TOMATO_DICE_SLUG);

        if ($game === null || $game->id !== $gameId) {
            return null;
        }

        $deck = $deckEngine->activeDeckBySlug($game, $deckSlug);

        if ($deck === null) {
            return null;
        }

        return $deckEngine->drawRandomPrompt($game, $level, $playSession, $deck);
    }

    private function prompt(?int $id): ?Prompt
    {
        return $id === null ? null : Prompt::query()->find($id);
    }

    private function clearRoll(): void
    {
        $this->actionPromptId = null;
        $this->zonePromptId = null;
        $this->durationPromptId = null;
    }
}
