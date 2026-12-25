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
#[Title('Mapa del cuerpo')]
class BodyMapGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

    /** @var array<int, string> */
    public array $marks = [];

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
        $game = $deckEngine->gameBySlug(DeckEngine::BODY_MAP_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'zonas');

        $this->intensity = $level->value;
        $this->remainingIds = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $this->marks = [];
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->resetTurns();
        $this->drawZone();
    }

    public function mark(string $sound, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        if (! in_array($sound, ['mas', 'asi', 'menos'], true)) {
            return;
        }

        $this->marks[$this->currentPromptId] = $sound;
        $this->completedCount++;
        $this->advanceZone();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->advanceZone();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->clearMap();
        $this->finished = true;
    }

    public function resetGame(): void
    {
        $this->clearMap();
        $this->reset(['intensity', 'completedCount', 'skippedCount', 'finished']);
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        return view('livewire.body-map-game', [
            'prompt' => $blocked ? null : $this->currentPrompt(),
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
            'visibleMarks' => $blocked ? [] : $this->markSummary(),
        ]);
    }

    private function drawZone(): void
    {
        $nextId = array_shift($this->remainingIds);

        if ($nextId === null) {
            $this->currentPromptId = null;
            $this->marks = [];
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

    /**
     * @return list<array{zone: string, sound: string}>
     */
    private function markSummary(): array
    {
        if ($this->marks === []) {
            return [];
        }

        $prompts = Prompt::query()->whereIn('id', array_keys($this->marks))->get()->keyBy('id');
        $summary = [];

        foreach ($this->marks as $promptId => $sound) {
            $prompt = $prompts->get($promptId);

            if ($prompt === null) {
                continue;
            }

            $summary[] = [
                'zone' => $prompt->body,
                'sound' => match ($sound) {
                    'mas' => 'Más',
                    'asi' => 'Así',
                    default => 'Menos',
                },
            ];
        }

        return $summary;
    }

    private function clearMap(): void
    {
        $this->currentPromptId = null;
        $this->remainingIds = [];
        $this->marks = [];
    }
}
