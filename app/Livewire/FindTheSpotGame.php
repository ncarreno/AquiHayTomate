<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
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
#[Title('Encuentra el punto')]
class FindTheSpotGame extends Component
{
    use HasGameTurns;
    use HasSessionTimer;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $durationMinutes = null;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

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
        $game = $deckEngine->gameBySlug(DeckEngine::FIND_THE_SPOT_SLUG);
        $deck = $game === null ? null : $deckEngine->activeDeckBySlug($game, 'pistas');

        if ($level === null || $game === null) {
            return;
        }

        $ids = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);

        if (($playSession->limits()['venda'] ?? LimitChoice::Maybe->value) === LimitChoice::No->value) {
            $ids = Prompt::query()
                ->whereIn('id', $ids)
                ->get()
                ->reject(fn (Prompt $prompt): bool => in_array('venda', $prompt->limit_tags ?? [], true))
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all();
        }

        if ($ids === []) {
            $this->finished = true;
            $this->currentPromptId = null;

            return;
        }

        $this->durationMinutes = $minutes;
        $this->remainingIds = $ids;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->timeUp = false;
        $this->resetTurns();
        $this->drawHint();
        $this->startTimer($minutes * 60);
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || $this->timeUp || $this->finished) {
            return;
        }

        $this->completedCount++;
        $this->advanceTurn();
        $this->drawHint();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || $this->timeUp || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->advanceTurn();
        $this->drawHint();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->stopTimer();
        $this->finished = true;
        $this->timeUp = false;
        $this->currentPromptId = null;
        $this->remainingIds = [];
    }

    public function resetGame(): void
    {
        $this->stopTimer();
        $this->reset([
            'intensity',
            'durationMinutes',
            'currentPromptId',
            'remainingIds',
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

        return view('livewire.find-the-spot-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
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
        $this->currentPromptId = null;
    }

    /**
     * @return list<int>
     */
    private function allowedDurations(): array
    {
        return [1, 2, 3];
    }

    private function drawHint(): void
    {
        $nextId = array_shift($this->remainingIds);
        $this->currentPromptId = $nextId;
    }

    private function currentPrompt(): ?Prompt
    {
        return $this->currentPromptId === null ? null : Prompt::query()->find($this->currentPromptId);
    }

    private function remainingLabel(): string
    {
        $seconds = $this->remainingSeconds;
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $rest);
    }
}
