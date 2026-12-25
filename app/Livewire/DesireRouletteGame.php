<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Livewire\Concerns\HasGameTurns;
use App\Livewire\Concerns\RequiresPlayableSession;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Ruleta de deseos')]
class DesireRouletteGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    /** @var list<string> */
    public array $sectors = [];

    public string $newSector = '';

    public ?int $editingIndex = null;

    public string $editingText = '';

    public ?string $result = null;

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public bool $ready = false;

    public function start(string $intensity, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();
        $game = $deckEngine->gameBySlug(DeckEngine::DESIRE_ROULETTE_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'sectores');
        $ids = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);

        $this->intensity = $level->value;
        $this->sectors = $deckEngine->playablePrompts($game, $playSession, $deck)
            ->filter(fn ($prompt): bool => in_array($prompt->id, $ids, true))
            ->pluck('body')
            ->values()
            ->all();
        $this->newSector = '';
        $this->editingIndex = null;
        $this->editingText = '';
        $this->result = null;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = false;
        $this->ready = false;
        $this->resetTurns();
    }

    public function addSector(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->intensity === null || $this->ready || $this->finished) {
            return;
        }

        $text = $this->normalizedSector($this->newSector);

        if ($text === null || count($this->sectors) >= 12) {
            return;
        }

        $this->sectors[] = $text;
        $this->newSector = '';
    }

    public function editSector(int $index, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->ready || ! isset($this->sectors[$index])) {
            return;
        }

        $this->editingIndex = $index;
        $this->editingText = $this->sectors[$index];
    }

    public function saveSector(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->editingIndex === null || ! isset($this->sectors[$this->editingIndex])) {
            return;
        }

        $text = $this->normalizedSector($this->editingText);

        if ($text === null) {
            return;
        }

        $this->sectors[$this->editingIndex] = $text;
        $this->editingIndex = null;
        $this->editingText = '';
    }

    public function removeSector(int $index, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->ready || ! isset($this->sectors[$index])) {
            return;
        }

        unset($this->sectors[$index]);
        $this->sectors = array_values($this->sectors);
        $this->editingIndex = null;
        $this->editingText = '';
    }

    public function confirmSectors(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || count($this->sectors) < 2) {
            return;
        }

        $this->ready = true;
        $this->result = null;
    }

    public function spin(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || ! $this->ready || $this->finished || count($this->sectors) < 2) {
            return;
        }

        $this->result = $this->sectors[array_rand($this->sectors)];
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->result === null) {
            return;
        }

        $this->completedCount++;
        $this->result = null;
        $this->advanceTurn();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || ! $this->ready || $this->finished) {
            return;
        }

        $this->skippedCount++;
        $this->result = null;
        $this->advanceTurn();
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->finished = true;
        $this->result = null;
        $this->sectors = [];
        $this->ready = false;
    }

    public function resetGame(): void
    {
        $this->reset([
            'intensity',
            'sectors',
            'newSector',
            'editingIndex',
            'editingText',
            'result',
            'completedCount',
            'skippedCount',
            'finished',
            'ready',
        ]);
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        return view('livewire.desire-roulette-game', [
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'visibleSectors' => $blocked ? [] : $this->sectors,
            'visibleResult' => $blocked ? null : $this->result,
        ]);
    }

    private function normalizedSector(string $value): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if ($text === '' || mb_strlen($text) > 80) {
            return null;
        }

        return $text;
    }
}
