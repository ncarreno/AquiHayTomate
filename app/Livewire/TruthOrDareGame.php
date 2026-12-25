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
#[Title('Verdad o reto')]
class TruthOrDareGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?string $choice = null;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $truthIds = [];

    /** @var list<int> */
    public array $dareIds = [];

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public function start(string $intensity, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();
        $game = $deckEngine->gameBySlug(DeckEngine::TRUTH_OR_DARE_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $truthDeck = $deckEngine->activeDeckBySlug($game, 'verdades');
        $dareDeck = $deckEngine->activeDeckBySlug($game, 'retos');

        $this->intensity = $level->value;
        $this->truthIds = $truthDeck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $truthDeck);
        $this->dareIds = $dareDeck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $dareDeck);
        $this->choice = null;
        $this->currentPromptId = null;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = $this->truthIds === [] && $this->dareIds === [];
        $this->resetTurns();
    }

    public function choose(string $choice, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished || $this->currentPromptId !== null) {
            return;
        }

        if (! in_array($choice, ['verdad', 'reto'], true)) {
            return;
        }

        $ids = $choice === 'verdad' ? $this->truthIds : $this->dareIds;

        if ($ids === []) {
            return;
        }

        $nextId = array_shift($ids);

        if ($choice === 'verdad') {
            $this->truthIds = $ids;
        } else {
            $this->dareIds = $ids;
        }

        $this->choice = $choice;
        $this->currentPromptId = $nextId;
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        $this->completedCount++;
        $this->finishTurn();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->finishTurn();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->finished = true;
        $this->currentPromptId = null;
        $this->choice = null;
    }

    public function resetGame(): void
    {
        $this->reset(['intensity', 'choice', 'currentPromptId', 'truthIds', 'dareIds', 'completedCount', 'skippedCount', 'finished']);
        $this->resetTurns();
    }

    public function currentPrompt(): ?Prompt
    {
        if ($this->currentPromptId === null) {
            return null;
        }

        return Prompt::query()->find($this->currentPromptId);
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        return view('livewire.truth-or-dare-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingTruths' => count($this->truthIds),
            'remainingDares' => count($this->dareIds),
        ]);
    }

    private function finishTurn(): void
    {
        $this->currentPromptId = null;
        $this->choice = null;
        $this->advanceTurn();
        $this->finished = $this->truthIds === [] && $this->dareIds === [];
    }
}
