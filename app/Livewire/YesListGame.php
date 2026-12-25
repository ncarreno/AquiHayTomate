<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Livewire\Concerns\HasGameTurns;
use App\Livewire\Concerns\RequiresPlayableSession;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Lista de síes')]
class YesListGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public string $phase = 'intensity';

    /** @var list<int> */
    public array $desireIds = [];

    /** @var array<int, bool> */
    public array $marksOne = [];

    /** @var array<int, bool> */
    public array $marksTwo = [];

    /** @var list<int> */
    public array $matchIds = [];

    public int $matchIndex = 0;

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
        $game = $deckEngine->gameBySlug(DeckEngine::YES_LIST_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'deseos');

        $this->clearPrivateState();
        $this->intensity = $level->value;
        $this->desireIds = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $this->phase = $this->desireIds === [] ? 'empty' : 'mark';
        $this->finished = $this->desireIds === [];
        $this->resetTurns();
    }

    public function mark(int $promptId, bool $accepted, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'mark') {
            return;
        }

        if (! in_array($promptId, $this->desireIds, true)) {
            return;
        }

        if ($this->currentTurn === 1) {
            $this->marksOne[$promptId] = $accepted;
        } else {
            $this->marksTwo[$promptId] = $accepted;
        }
    }

    public function finishMarking(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'mark') {
            return;
        }

        $marks = $this->currentTurn === 1 ? $this->marksOne : $this->marksTwo;

        if (count($marks) < count($this->desireIds)) {
            return;
        }

        if ($this->currentTurn === 1) {
            $this->advanceTurn();

            return;
        }

        $this->matchIds = [];

        foreach ($this->desireIds as $promptId) {
            if (($this->marksOne[$promptId] ?? false) && ($this->marksTwo[$promptId] ?? false)) {
                $this->matchIds[] = $promptId;
            }
        }

        $this->marksOne = [];
        $this->marksTwo = [];
        $this->matchIndex = 0;
        $this->phase = $this->matchIds === [] ? 'empty' : 'play';
        $this->currentTurn = 1;
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'play' || ! isset($this->matchIds[$this->matchIndex])) {
            return;
        }

        $this->completedCount++;
        $this->advanceMatch();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->finished) {
            return;
        }

        $this->skippedCount++;

        if ($this->phase === 'play') {
            $this->advanceMatch();

            return;
        }

        if ($this->phase === 'mark') {
            $promptId = $this->desireIds[count($this->currentTurn === 1 ? $this->marksOne : $this->marksTwo)] ?? null;

            if ($promptId !== null) {
                $this->mark($promptId, false, $playSession);
            }
        }
    }

    public function finish(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $this->clearPrivateState();
        $this->finished = true;
        $this->phase = 'finished';
    }

    public function resetGame(): void
    {
        $this->clearPrivateState();
        $this->reset(['intensity', 'completedCount', 'skippedCount', 'finished']);
        $this->phase = 'intensity';
        $this->resetTurns();
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);
        $marks = $this->currentTurn === 1 ? $this->marksOne : $this->marksTwo;

        return view('livewire.yes-list-game', [
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'desires' => $blocked ? collect() : $this->prompts($this->desireIds),
            'visibleMarks' => $blocked ? [] : $marks,
            'currentMatch' => $blocked ? null : $this->prompt($this->matchIds[$this->matchIndex] ?? null),
            'matches' => $blocked ? collect() : $this->prompts($this->matchIds),
        ]);
    }

    private function advanceMatch(): void
    {
        $this->matchIndex++;
        $this->advanceTurn();

        if (! isset($this->matchIds[$this->matchIndex])) {
            $this->clearPrivateState();
            $this->finished = true;
            $this->phase = 'finished';
        }
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Prompt>
     */
    private function prompts(array $ids)
    {
        if ($ids === []) {
            return collect();
        }

        $prompts = Prompt::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)
            ->map(fn (int $id): ?Prompt => $prompts->get($id))
            ->filter()
            ->values();
    }

    private function prompt(?int $id): ?Prompt
    {
        return $id === null ? null : Prompt::query()->find($id);
    }

    private function clearPrivateState(): void
    {
        $this->desireIds = [];
        $this->marksOne = [];
        $this->marksTwo = [];
        $this->matchIds = [];
        $this->matchIndex = 0;
    }
}
