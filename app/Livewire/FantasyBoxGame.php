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
#[Title('Caja de fantasías')]
class FantasyBoxGame extends Component
{
    use HasGameTurns;
    use RequiresPlayableSession;

    public ?string $intensity = null;

    public string $phase = 'intensity';

    public string $draft = '';

    /** @var list<string> */
    public array $fantasiesOne = [];

    /** @var list<string> */
    public array $fantasiesTwo = [];

    /** @var list<string> */
    public array $suggestions = [];

    /** @var list<string> */
    public array $box = [];

    /** @var array<int, bool> */
    public array $votesOne = [];

    /** @var array<int, bool> */
    public array $votesTwo = [];

    /** @var list<string> */
    public array $matches = [];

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
        $game = $deckEngine->gameBySlug(DeckEngine::FANTASY_BOX_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'sugerencias');
        $ids = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);

        $this->clearPrivateState();
        $this->intensity = $level->value;
        $this->phase = 'write';
        $this->suggestions = $deckEngine->playablePrompts($game, $playSession, $deck)
            ->filter(fn ($prompt): bool => in_array($prompt->id, $ids, true))
            ->pluck('body')
            ->take(4)
            ->values()
            ->all();
        $this->resetTurns();
    }

    public function addFantasy(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'write') {
            return;
        }

        $text = $this->normalizedText($this->draft);

        if ($text === null) {
            return;
        }

        if ($this->currentTurn === 1) {
            if (count($this->fantasiesOne) >= 5 || in_array($text, $this->fantasiesOne, true)) {
                return;
            }

            $this->fantasiesOne[] = $text;
        } else {
            if (count($this->fantasiesTwo) >= 5 || in_array($text, $this->fantasiesTwo, true)) {
                return;
            }

            $this->fantasiesTwo[] = $text;
        }

        $this->draft = '';
    }

    public function useSuggestion(int $index, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'write' || ! isset($this->suggestions[$index])) {
            return;
        }

        $this->draft = $this->suggestions[$index];
        $this->addFantasy($playSession);
    }

    public function finishWriting(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'write') {
            return;
        }

        $written = $this->currentTurn === 1 ? $this->fantasiesOne : $this->fantasiesTwo;

        if ($written === []) {
            return;
        }

        if ($this->currentTurn === 1) {
            $this->advanceTurn();
            $this->draft = '';

            return;
        }

        $this->box = array_values(array_unique([...$this->fantasiesOne, ...$this->fantasiesTwo]));
        $this->fantasiesOne = [];
        $this->fantasiesTwo = [];
        $this->suggestions = [];
        $this->phase = 'vote';
        $this->currentTurn = 1;
        $this->votesOne = [];
        $this->votesTwo = [];
    }

    public function vote(int $index, bool $accepted, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'vote' || ! isset($this->box[$index])) {
            return;
        }

        if ($this->currentTurn === 1) {
            $this->votesOne[$index] = $accepted;
        } else {
            $this->votesTwo[$index] = $accepted;
        }
    }

    public function finishVoting(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'vote') {
            return;
        }

        $votes = $this->currentTurn === 1 ? $this->votesOne : $this->votesTwo;

        if (count($votes) < count($this->box)) {
            return;
        }

        if ($this->currentTurn === 1) {
            $this->advanceTurn();

            return;
        }

        $this->matches = [];

        foreach ($this->box as $index => $fantasy) {
            if (($this->votesOne[$index] ?? false) && ($this->votesTwo[$index] ?? false)) {
                $this->matches[] = $fantasy;
            }
        }

        $this->matchIndex = 0;
        $this->phase = $this->matches === [] ? 'empty' : 'play';
        $this->currentTurn = 1;
        $this->box = [];
        $this->votesOne = [];
        $this->votesTwo = [];
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->phase !== 'play' || ! isset($this->matches[$this->matchIndex])) {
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

        if ($this->phase === 'vote') {
            $votes = $this->currentTurn === 1 ? $this->votesOne : $this->votesTwo;
            $nextIndex = count($votes);

            if (isset($this->box[$nextIndex])) {
                $this->vote($nextIndex, false, $playSession);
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
        $writing = $this->currentTurn === 1 ? $this->fantasiesOne : $this->fantasiesTwo;
        $votes = $this->currentTurn === 1 ? $this->votesOne : $this->votesTwo;

        return view('livewire.fantasy-box-game', [
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'turnLabel' => $this->turnLabel($playSession),
            'visibleFantasies' => $blocked ? [] : $writing,
            'visibleSuggestions' => $blocked ? [] : $this->suggestions,
            'visibleBox' => $blocked ? [] : $this->box,
            'visibleVotes' => $blocked ? [] : $votes,
            'visibleMatch' => $blocked ? null : ($this->matches[$this->matchIndex] ?? null),
        ]);
    }

    private function advanceMatch(): void
    {
        $this->matchIndex++;
        $this->advanceTurn();

        if (! isset($this->matches[$this->matchIndex])) {
            $this->clearPrivateState();
            $this->finished = true;
            $this->phase = 'finished';
        }
    }

    private function normalizedText(string $value): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if ($text === '' || mb_strlen($text) > 140) {
            return null;
        }

        return $text;
    }

    private function clearPrivateState(): void
    {
        $this->draft = '';
        $this->fantasiesOne = [];
        $this->fantasiesTwo = [];
        $this->suggestions = [];
        $this->box = [];
        $this->votesOne = [];
        $this->votesTwo = [];
        $this->matches = [];
        $this->matchIndex = 0;
    }
}
