<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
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
#[Title('Yo nunca')]
class NeverHaveIEverGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $currentPromptId = null;

    public ?int $consequencePromptId = null;

    public ?string $answer = null;

    public ?string $consequence = null;

    /** @var list<int> */
    public array $remainingIds = [];

    /** @var list<int> */
    public array $miniDareIds = [];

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
        $game = $deckEngine->gameBySlug(DeckEngine::NEVER_HAVE_I_EVER_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $statements = $deckEngine->activeDeckBySlug($game, 'afirmaciones');
        $miniDares = $deckEngine->activeDeckBySlug($game, 'mini-retos');

        $this->intensity = $level->value;
        $this->remainingIds = $statements === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $statements);
        $this->miniDareIds = $miniDares === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $miniDares);
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->resetRound();
        $this->resetTurns();
        $this->drawStatement();
    }

    public function answerNever(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || $this->answer !== null) {
            return;
        }

        $this->answer = 'nunca';
        $this->completedCount++;
        $this->nextTurn();
    }

    public function answerYes(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || $this->answer !== null) {
            return;
        }

        $this->answer = 'si';
    }

    public function chooseConsequence(string $consequence, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->answer !== 'si' || $this->consequence !== null) {
            return;
        }

        if (! in_array($consequence, ['mini-reto', 'sorbo', 'beso'], true)) {
            return;
        }

        if ($consequence === 'beso' && ($playSession->limits()['besos'] ?? LimitChoice::Maybe->value) === LimitChoice::No->value) {
            return;
        }

        $this->consequence = $consequence;

        if ($consequence === 'mini-reto') {
            $this->drawMiniDare($deckEngine, $playSession);
        }
    }

    public function completeConsequence(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->answer !== 'si' || $this->consequence === null) {
            return;
        }

        $this->completedCount++;
        $this->nextTurn();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        $this->skippedCount++;
        $this->nextTurn();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->finished = true;
        $this->currentPromptId = null;
        $this->resetRound();
    }

    public function resetGame(): void
    {
        $this->reset([
            'intensity',
            'currentPromptId',
            'consequencePromptId',
            'answer',
            'consequence',
            'remainingIds',
            'miniDareIds',
            'completedCount',
            'skippedCount',
            'finished',
        ]);
        $this->resetTurns();
    }

    public function currentPrompt(): ?Prompt
    {
        return $this->currentPromptId === null ? null : Prompt::query()->find($this->currentPromptId);
    }

    public function consequencePrompt(): ?Prompt
    {
        return $this->consequencePromptId === null ? null : Prompt::query()->find($this->consequencePromptId);
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);
        $kissesAllowed = ($playSession->limits()['besos'] ?? LimitChoice::Maybe->value) !== LimitChoice::No->value;

        return view('livewire.never-have-i-ever-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'miniDare' => $blocked ? null : $this->consequencePrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
            'kissesAllowed' => $kissesAllowed,
        ]);
    }

    private function drawStatement(): void
    {
        $nextId = array_shift($this->remainingIds);

        if ($nextId === null) {
            $this->currentPromptId = null;
            $this->finished = true;

            return;
        }

        $this->currentPromptId = $nextId;
        $this->finished = false;
        $this->resetRound();
    }

    private function drawMiniDare(DeckEngine $deckEngine, PlaySession $playSession): void
    {
        $nextId = array_shift($this->miniDareIds);

        if ($nextId !== null) {
            $this->consequencePromptId = $nextId;

            return;
        }

        $game = $deckEngine->gameBySlug(DeckEngine::NEVER_HAVE_I_EVER_SLUG);
        $level = CardIntensity::tryFrom((string) $this->intensity);
        $deck = $game === null ? null : $deckEngine->activeDeckBySlug($game, 'mini-retos');

        if ($game === null || $level === null || $deck === null) {
            $this->consequencePromptId = null;

            return;
        }

        $this->miniDareIds = $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $this->consequencePromptId = array_shift($this->miniDareIds);
    }

    private function nextTurn(): void
    {
        $this->advanceTurn();
        $this->drawStatement();
    }

    private function resetRound(): void
    {
        $this->answer = null;
        $this->consequence = null;
        $this->consequencePromptId = null;
    }
}
