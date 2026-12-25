<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\Concerns\HasGameTurns;
use App\Livewire\Concerns\HasSessionTimer;
use App\Livewire\Concerns\RequiresPlayableSession;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Escenas cortas')]
class ShortScenesGame extends Component
{
    use HasGameTurns;
    use HasSessionTimer;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?string $scene = null;

    public ?int $durationMinutes = null;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public bool $deckExhausted = false;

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
        $this->scene = null;
        $this->durationMinutes = null;
    }

    public function chooseScene(string $scene, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null) {
            return;
        }

        if (! in_array($scene, $this->sceneSlugs($playSession), true)) {
            return;
        }

        $this->scene = $scene;
        $this->durationMinutes = null;
    }

    public function start(int $minutes, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->scene === null) {
            return;
        }

        if (! in_array($minutes, $this->allowedDurations(), true)) {
            return;
        }

        if (! in_array($this->scene, $this->sceneSlugs($playSession), true)) {
            return;
        }

        $level = CardIntensity::tryFrom($this->intensity);
        $game = $deckEngine->gameBySlug(DeckEngine::SHORT_SCENES_SLUG);
        $deck = $game === null ? null : $deckEngine->activeDeckBySlug($game, $this->scene);

        if ($level === null || $game === null) {
            return;
        }

        $this->durationMinutes = $minutes;
        $this->remainingIds = $deck === null ? [] : $this->orderedPromptIds($deckEngine, $game, $level, $playSession, $deck);
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->deckExhausted = false;
        $this->timeUp = false;
        $this->resetTurns();
        $this->drawBeat();
        $this->startTimer($minutes * 60);
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null || $this->timeUp) {
            return;
        }

        $this->completedCount++;
        $this->advanceBeat();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->skippedCount++;

        if ($this->currentPromptId === null || $this->timeUp) {
            return;
        }

        $this->advanceBeat();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->stopTimer();
        $this->finished = true;
        $this->deckExhausted = false;
        $this->timeUp = false;
        $this->currentPromptId = null;
        $this->remainingIds = [];
    }

    public function resetGame(): void
    {
        $this->stopTimer();
        $this->reset([
            'intensity',
            'scene',
            'durationMinutes',
            'currentPromptId',
            'remainingIds',
            'completedCount',
            'skippedCount',
            'finished',
            'deckExhausted',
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

        return view('livewire.short-scenes-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'scenes' => $this->availableScenes($playSession),
            'durations' => $this->allowedDurations(),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'sceneLabel' => $this->sceneLabel(),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
            'remainingLabel' => $this->remainingLabel(),
        ]);
    }

    protected function onTimerFinished(): void
    {
        $this->timeUp = true;
        $this->currentPromptId = null;
        $this->remainingIds = [];
    }

    /**
     * @return list<int>
     */
    private function allowedDurations(): array
    {
        return [5, 7, 10];
    }

    /**
     * @return list<string>
     */
    private function sceneSlugs(PlaySession $playSession): array
    {
        return array_keys($this->availableScenes($playSession));
    }

    /**
     * @return array<string, string>
     */
    private function availableScenes(PlaySession $playSession): array
    {
        $scenes = [
            'desconocidos' => 'Desconocidos',
            'reencuentro' => 'Reencuentro',
            'masaje' => 'Masaje profesional ficticio',
        ];

        $limits = $playSession->limits();

        if (($limits['roles'] ?? LimitChoice::Maybe->value) === LimitChoice::No->value) {
            return [];
        }

        if (($limits['masaje'] ?? LimitChoice::Maybe->value) === LimitChoice::No->value) {
            unset($scenes['masaje']);
        }

        return $scenes;
    }

    /**
     * @return list<int>
     */
    private function orderedPromptIds(
        DeckEngine $deckEngine,
        Game $game,
        CardIntensity $level,
        PlaySession $playSession,
        GameDeck $deck,
    ): array {
        return $deckEngine->playablePrompts($game, $playSession, $deck)
            ->filter(fn (Prompt $prompt): bool => $prompt->intensity === $level)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    private function drawBeat(): void
    {
        $nextId = array_shift($this->remainingIds);

        if ($nextId === null) {
            $this->stopTimer();
            $this->currentPromptId = null;
            $this->finished = true;
            $this->deckExhausted = true;

            return;
        }

        $this->currentPromptId = $nextId;
        $this->finished = false;
        $this->deckExhausted = false;
    }

    private function advanceBeat(): void
    {
        $this->advanceTurn();
        $this->drawBeat();
    }

    private function currentPrompt(): ?Prompt
    {
        return $this->currentPromptId === null ? null : Prompt::query()->find($this->currentPromptId);
    }

    private function sceneLabel(): string
    {
        return match ($this->scene) {
            'desconocidos' => 'Desconocidos',
            'reencuentro' => 'Reencuentro',
            'masaje' => 'Masaje profesional ficticio',
            default => '',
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
