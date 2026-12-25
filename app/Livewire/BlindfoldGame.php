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
#[Title('Ojos vendados')]
class BlindfoldGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public bool $consentAsked = false;

    public bool $usesBlindfold = false;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public bool $deckExhausted = false;

    public function start(string $intensity, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();
        $game = $deckEngine->gameBySlug(DeckEngine::BLINDFOLD_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $this->intensity = $level->value;
        $this->consentAsked = false;
        $this->usesBlindfold = false;
        $this->remainingIds = [];
        $this->currentPromptId = null;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->deckExhausted = false;
        $this->resetTurns();
    }

    public function acceptBlindfold(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->consentAsked) {
            return;
        }

        if (($playSession->limits()['venda'] ?? LimitChoice::Maybe->value) === LimitChoice::No->value) {
            return;
        }

        $this->beginPlay(true, $playSession, $deckEngine);
    }

    public function playWithEyesClosed(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->consentAsked) {
            return;
        }

        $this->beginPlay(false, $playSession, $deckEngine);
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

        if ($this->currentPromptId === null) {
            $this->advanceTurn();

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
    }

    public function resetGame(): void
    {
        $this->reset([
            'intensity',
            'consentAsked',
            'usesBlindfold',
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
        $blindfoldAllowed = ($playSession->limits()['venda'] ?? LimitChoice::Maybe->value) !== LimitChoice::No->value;

        return view('livewire.blindfold-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
            'blindfoldAllowed' => $blindfoldAllowed,
        ]);
    }

    private function beginPlay(bool $usesBlindfold, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        $level = CardIntensity::tryFrom((string) $this->intensity);
        $game = $deckEngine->gameBySlug(DeckEngine::BLINDFOLD_SLUG);
        $deck = $game === null ? null : $deckEngine->activeDeckBySlug($game, 'retos');

        if ($level === null || $game === null) {
            return;
        }

        $ids = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);

        if (! $usesBlindfold) {
            $ids = $this->withoutBlindfoldTags($ids);
        }

        $this->usesBlindfold = $usesBlindfold;
        $this->consentAsked = true;
        $this->remainingIds = $ids;
        $this->drawPrompt();
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function withoutBlindfoldTags(array $ids): array
    {
        return Prompt::query()
            ->whereIn('id', $ids)
            ->get()
            ->reject(fn (Prompt $prompt): bool => in_array('venda', $prompt->limit_tags ?? [], true))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->shuffle()
            ->values()
            ->all();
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
