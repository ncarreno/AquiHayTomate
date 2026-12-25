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
#[Title('Cuenta atrás')]
class CountdownGame extends Component
{
    use HasGameTurns;
    use HasSessionTimer;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $durationMinutes = null;

    public ?int $activityPromptId = null;

    public ?int $limitPromptId = null;

    /** @var list<int> */
    public array $activityIds = [];

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public bool $timeUp = false;

    public function chooseIntensity(string $intensity, PlaySession $playSession): void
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
        $this->durationMinutes = null;
    }

    public function start(int $minutes, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null) {
            return;
        }

        if (! in_array($minutes, $this->allowedDurations(), true)) {
            return;
        }

        $level = CardIntensity::tryFrom($this->intensity);
        $game = $deckEngine->gameBySlug(DeckEngine::COUNTDOWN_SLUG);

        if ($level === null || $game === null) {
            return;
        }

        $activityDeck = $deckEngine->activeDeckBySlug($game, 'caricias');
        $limitDeck = $deckEngine->activeDeckBySlug($game, 'limites');
        $activityIds = $activityDeck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $activityDeck);
        $limit = $limitDeck === null ? null : $deckEngine->drawRandomPrompt($game, $level, $playSession, $limitDeck);

        if ($activityIds === [] || $limit === null) {
            $this->finished = true;
            $this->activityPromptId = null;
            $this->limitPromptId = null;

            return;
        }

        $this->durationMinutes = $minutes;
        $this->activityIds = $activityIds;
        $this->limitPromptId = $limit->id;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->timeUp = false;
        $this->resetTurns();
        $this->drawActivity();
        $this->startTimer($minutes * 60);
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->activityPromptId === null || $this->timeUp || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->drawActivity();
        $this->advanceTurn();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->stopTimer();
        $this->finished = true;
        $this->timeUp = false;
        $this->activityPromptId = null;
    }

    public function resetGame(): void
    {
        $this->stopTimer();
        $this->reset([
            'intensity',
            'durationMinutes',
            'activityPromptId',
            'limitPromptId',
            'activityIds',
            'completedCount',
            'skippedCount',
            'finished',
            'timeUp',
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

        return view('livewire.countdown-game', [
            'activity' => $blocked ? null : $this->prompt($this->activityPromptId),
            'limit' => $blocked ? null : $this->prompt($this->limitPromptId),
            'levels' => CardIntensity::upTo($maximum),
            'durations' => $this->allowedDurations(),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingLabel' => $this->remainingLabel(),
        ]);
    }

    protected function onTimerFinished(): void
    {
        $this->timeUp = true;
        $this->completedCount++;
        $this->activityPromptId = null;
    }

    /**
     * @return list<int>
     */
    private function allowedDurations(): array
    {
        return [1, 3, 5, 7, 10];
    }

    private function drawActivity(): void
    {
        $nextId = array_shift($this->activityIds);

        if ($nextId === null) {
            $this->activityPromptId = null;

            return;
        }

        $this->activityPromptId = $nextId;
    }

    private function prompt(?int $id): ?Prompt
    {
        return $id === null ? null : Prompt::query()->find($id);
    }

    private function remainingLabel(): string
    {
        $seconds = $this->remainingSeconds;
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $rest);
    }
}
