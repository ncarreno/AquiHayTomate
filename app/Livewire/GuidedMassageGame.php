<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Livewire\Concerns\HasGameTurns;
use App\Livewire\Concerns\HasSessionTimer;
use App\Livewire\Concerns\RequiresPlayableSession;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Masaje guiado')]
class GuidedMassageGame extends Component
{
    use HasGameTurns;
    use HasSessionTimer;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

    public bool $zoneAccepted = false;

    public bool $zoneTimeUp = false;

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
        $game = $deckEngine->gameBySlug(DeckEngine::GUIDED_MASSAGE_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'zonas');

        $this->intensity = $level->value;
        $this->remainingIds = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->resetTurns();
        $this->drawZone();
    }

    public function acceptZone(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || $this->zoneAccepted) {
            return;
        }

        $this->zoneAccepted = true;
        $this->zoneTimeUp = false;
        $this->startTimer($this->zoneSeconds());
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || ! $this->zoneAccepted) {
            return;
        }

        $this->stopTimer();
        $this->completedCount++;
        $this->advanceZone();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->stopTimer();
        $this->skippedCount++;
        $this->advanceZone();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->stopTimer();
        $this->finished = true;
        $this->currentPromptId = null;
        $this->remainingIds = [];
        $this->zoneAccepted = false;
        $this->zoneTimeUp = false;
    }

    public function resetGame(): void
    {
        $this->stopTimer();
        $this->reset([
            'intensity',
            'currentPromptId',
            'remainingIds',
            'zoneAccepted',
            'zoneTimeUp',
            'completedCount',
            'skippedCount',
            'finished',
        ]);
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        if (! $blocked) {
            $this->syncTimer();
        }

        return view('livewire.guided-massage-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
            'remainingLabel' => $this->remainingLabel(),
        ]);
    }

    protected function onTimerFinished(): void
    {
        $this->zoneTimeUp = true;
    }

    private function drawZone(): void
    {
        $nextId = array_shift($this->remainingIds);
        $this->zoneAccepted = false;
        $this->zoneTimeUp = false;
        $this->stopTimer();

        if ($nextId === null) {
            $this->currentPromptId = null;
            $this->finished = true;

            return;
        }

        $this->currentPromptId = $nextId;
        $this->finished = false;
    }

    private function advanceZone(): void
    {
        $this->advanceTurn();
        $this->drawZone();
    }

    private function currentPrompt(): ?Prompt
    {
        return $this->currentPromptId === null ? null : Prompt::query()->find($this->currentPromptId);
    }

    private function zoneSeconds(): int
    {
        return match ($this->intensity) {
            CardIntensity::Medio->value => 180,
            CardIntensity::Intenso->value => 240,
            default => 120,
        };
    }

    private function remainingLabel(): string
    {
        $seconds = $this->remainingSeconds;
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $rest);
    }
}
