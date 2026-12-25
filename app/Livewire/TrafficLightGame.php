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
#[Title('Semáforo')]
class TrafficLightGame extends Component
{
    use HasGameTurns;
    use HasSessionTimer;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?string $color = null;

    public ?int $currentPromptId = null;

    /** @var array<string, list<int>> */
    public array $deckIds = [
        'verde' => [],
        'amarillo' => [],
        'rojo' => [],
    ];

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
        $game = $deckEngine->gameBySlug(DeckEngine::TRAFFIC_LIGHT_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        foreach (['verde', 'amarillo', 'rojo'] as $deckSlug) {
            $deck = $deckEngine->activeDeckBySlug($game, $deckSlug);
            $this->deckIds[$deckSlug] = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        }

        $this->intensity = $level->value;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->resetTurns();
        $this->enterColor('verde', $playSession, $deckEngine);
    }

    public function skip(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->color === null || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->drawPrompt($this->color, $playSession, $deckEngine);
        $this->advanceTurn();
    }

    public function continueAfterRed(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->color !== 'rojo' || $this->finished) {
            return;
        }

        $this->completedCount++;
        $this->enterColor('verde', $playSession, $deckEngine);
        $this->advanceTurn();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->stopTimer();
        $this->finished = true;
        $this->color = null;
        $this->currentPromptId = null;
    }

    public function resetGame(): void
    {
        $this->stopTimer();
        $this->reset(['intensity', 'color', 'currentPromptId', 'completedCount', 'skippedCount', 'finished']);
        $this->deckIds = [
            'verde' => [],
            'amarillo' => [],
            'rojo' => [],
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

        return view('livewire.traffic-light-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingLabel' => $this->remainingLabel(),
            'colorLabel' => $this->colorLabel(),
        ]);
    }

    protected function onTimerFinished(): void
    {
        $playSession = app(PlaySession::class);
        $deckEngine = app(DeckEngine::class);

        if ($this->color === 'verde') {
            $this->enterColor('amarillo', $playSession, $deckEngine);

            return;
        }

        if ($this->color === 'amarillo') {
            $this->enterColor('rojo', $playSession, $deckEngine);
        }
    }

    private function enterColor(string $color, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        $this->color = $color;
        $this->drawPrompt($color, $playSession, $deckEngine);

        if ($this->currentPromptId === null) {
            $this->finished = true;
            $this->stopTimer();

            return;
        }

        if ($color === 'rojo') {
            $this->stopTimer();

            return;
        }

        $this->startTimer($color === 'verde' ? 45 : 20);
    }

    private function drawPrompt(string $color, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        $nextId = array_shift($this->deckIds[$color]);

        if ($nextId !== null) {
            $this->deckIds[$color] = array_values($this->deckIds[$color]);
            $this->currentPromptId = $nextId;

            return;
        }

        $level = CardIntensity::tryFrom((string) $this->intensity);
        $game = $deckEngine->gameBySlug(DeckEngine::TRAFFIC_LIGHT_SLUG);
        $deck = $game === null ? null : $deckEngine->activeDeckBySlug($game, $color);

        if ($game === null || $level === null || $deck === null) {
            $this->currentPromptId = null;

            return;
        }

        $this->deckIds[$color] = $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $this->currentPromptId = array_shift($this->deckIds[$color]);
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

    private function colorLabel(): string
    {
        return match ($this->color) {
            'verde' => 'Verde',
            'amarillo' => 'Amarillo',
            'rojo' => 'Rojo',
            default => '',
        };
    }
}
