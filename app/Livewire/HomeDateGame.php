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
#[Title('Cita en casa')]
class HomeDateGame extends Component
{
    use HasGameTurns;
    use HasSessionTimer;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $durationMinutes = null;

    public ?string $phase = null;

    public ?int $currentPromptId = null;

    /** @var array<string, list<int>> */
    public array $phaseIds = [
        'ambiente' => [],
        'conversacion' => [],
        'juego' => [],
        'cierre' => [],
    ];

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
        $game = $deckEngine->gameBySlug(DeckEngine::HOME_DATE_SLUG);

        if ($level === null || $game === null) {
            return;
        }

        foreach ($this->phases() as $phase) {
            $deck = $deckEngine->activeDeckBySlug($game, $phase);
            $this->phaseIds[$phase] = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        }

        $this->durationMinutes = $minutes;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->timeUp = false;
        $this->resetTurns();
        $this->enterPhase('ambiente');
        $this->startTimer($minutes * 60);
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase === null || $this->finished || $this->timeUp) {
            return;
        }

        $this->completedCount++;
        $this->advanceTurn();
        $this->nextPhase();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->skippedCount++;

        if ($this->phase === null || $this->timeUp) {
            return;
        }

        $this->advanceTurn();
        $this->nextPhase();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->stopTimer();
        $this->finished = true;
        $this->timeUp = false;
        $this->phase = null;
        $this->currentPromptId = null;
        $this->phaseIds = [
            'ambiente' => [],
            'conversacion' => [],
            'juego' => [],
            'cierre' => [],
        ];
    }

    public function resetGame(): void
    {
        $this->stopTimer();
        $this->reset([
            'intensity',
            'durationMinutes',
            'phase',
            'currentPromptId',
            'completedCount',
            'skippedCount',
            'finished',
            'timeUp',
        ]);
        $this->phaseIds = [
            'ambiente' => [],
            'conversacion' => [],
            'juego' => [],
            'cierre' => [],
        ];
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        if (! $blocked) {
            $this->syncTimer();
        }

        return view('livewire.home-date-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'durations' => $this->allowedDurations(),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingLabel' => $this->remainingLabel(),
            'phaseLabel' => $this->phaseLabel(),
            'phasePlan' => $this->phasePlan(),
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
        return [45, 60, 75, 90];
    }

    /**
     * @return list<string>
     */
    private function phases(): array
    {
        return ['ambiente', 'conversacion', 'juego', 'cierre'];
    }

    private function enterPhase(string $phase): void
    {
        $this->phase = $phase;
        $nextId = array_shift($this->phaseIds[$phase]);
        $this->currentPromptId = $nextId;

        if ($nextId === null) {
            $this->nextPhase();
        }
    }

    private function nextPhase(): void
    {
        $phases = $this->phases();
        $index = array_search($this->phase, $phases, true);

        if ($index === false || $index === count($phases) - 1) {
            $this->stopTimer();
            $this->finished = true;
            $this->phase = null;
            $this->currentPromptId = null;

            return;
        }

        $this->enterPhase($phases[$index + 1]);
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

    private function phaseLabel(): string
    {
        return match ($this->phase) {
            'ambiente' => 'Ambiente',
            'conversacion' => 'Conversación',
            'juego' => 'Juego',
            'cierre' => 'Cierre',
            default => '',
        };
    }

    /**
     * @return array<string, int>
     */
    private function phasePlan(): array
    {
        $total = $this->durationMinutes ?? 60;

        return [
            'Ambiente' => (int) round($total * 0.15),
            'Conversación' => (int) round($total * 0.25),
            'Juego' => (int) round($total * 0.40),
            'Cierre' => (int) round($total * 0.20),
        ];
    }
}
