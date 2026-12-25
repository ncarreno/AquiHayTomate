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
#[Title('Lectura a dos')]
class PairedReadingGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public bool $accepted = false;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public bool $deckExhausted = false;

    public function start(string $intensity, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum)) {
            return;
        }

        $this->intensity = $level->value;
        $this->accepted = false;
        $this->remainingIds = [];
        $this->currentPromptId = null;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->deckExhausted = false;
        $this->resetTurns();
    }

    public function accept(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->accepted) {
            return;
        }

        $level = CardIntensity::tryFrom($this->intensity);
        $game = $deckEngine->gameBySlug(DeckEngine::PAIRED_READING_SLUG);
        $deck = $game === null ? null : $deckEngine->activeDeckBySlug($game, 'fragmentos');

        if ($level === null || $game === null) {
            return;
        }

        $this->accepted = true;
        $this->remainingIds = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $this->drawPrompt();
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        $this->completedCount++;
        $this->advancePrompt();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->skippedCount++;

        if (! $this->accepted || $this->currentPromptId === null) {
            return;
        }

        $this->advancePrompt();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->finished = true;
        $this->deckExhausted = false;
        $this->currentPromptId = null;
        $this->remainingIds = [];
        $this->accepted = false;
    }

    public function resetGame(): void
    {
        $this->reset([
            'intensity',
            'accepted',
            'currentPromptId',
            'remainingIds',
            'completedCount',
            'skippedCount',
            'finished',
            'deckExhausted',
        ]);
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        return view('livewire.paired-reading-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
        ]);
    }

    private function drawPrompt(): void
    {
        $nextId = array_shift($this->remainingIds);

        if ($nextId === null) {
            $this->currentPromptId = null;
            $this->finished = true;
            $this->deckExhausted = true;

            return;
        }

        $this->currentPromptId = $nextId;
        $this->finished = false;
        $this->deckExhausted = false;
    }

    private function advancePrompt(): void
    {
        $this->advanceTurn();
        $this->drawPrompt();
    }

    private function currentPrompt(): ?Prompt
    {
        return $this->currentPromptId === null ? null : Prompt::query()->find($this->currentPromptId);
    }
}
