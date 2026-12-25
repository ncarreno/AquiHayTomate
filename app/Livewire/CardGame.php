<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Models\AccessPass;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PassCookie;
use App\Support\PlaySession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Cartas de Tomate')]
class CardGame extends Component
{
    public ?string $intensity = null;

    public ?int $currentPromptId = null;

    /** @var list<int> */
    public array $remainingIds = [];

    /** @var list<int> */
    public array $seenIds = [];

    public int $completedCount = 0;

    public int $skippedCount = 0;

    public bool $finished = false;

    public function boot(PassCookie $passCookie, PlaySession $playSession): void
    {
        $pass = $passCookie->current(request());

        if ($pass === null) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        if (! $playSession->isReady($pass)) {
            abort(403, 'Completad el consentimiento antes de jugar.');
        }
    }

    #[On('play-session-updated')]
    public function refreshFromSession(): void
    {
        // Re-render so pause and discrete mode hide the current card.
    }

    public function start(string $intensity, PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();
        $game = $deckEngine->gameBySlug(DeckEngine::TOMATO_CARDS_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $ids = $deckEngine->shuffledPromptIds($game, $level, $playSession);

        $this->intensity = $level->value;
        $this->remainingIds = $ids;
        $this->seenIds = [];
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = $ids === [];
        $this->currentPromptId = null;

        $this->draw();
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        $this->completedCount++;
        $this->draw();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        $this->skippedCount++;
        $this->draw();
    }

    public function soften(PlaySession $playSession, DeckEngine $deckEngine): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentPromptId === null) {
            return;
        }

        $current = $this->currentPrompt();
        $game = $deckEngine->gameBySlug(DeckEngine::TOMATO_CARDS_SLUG);

        if ($current === null || $game === null) {
            return;
        }

        $softer = $deckEngine->findSofterPrompt($game, $current, $playSession, $this->seenIds);

        if ($softer === null) {
            return;
        }

        $this->currentPromptId = $softer->id;
        $this->seenIds[] = $softer->id;
        $this->finished = false;
    }

    public function resetGame(): void
    {
        $this->reset(['intensity', 'currentPromptId', 'remainingIds', 'seenIds', 'completedCount', 'skippedCount', 'finished']);
    }

    public function currentPrompt(): ?Prompt
    {
        if ($this->currentPromptId === null) {
            return null;
        }

        return Prompt::query()->find($this->currentPromptId);
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);
        $prompt = $blocked ? null : $this->currentPrompt();

        return view('livewire.card-game', [
            'prompt' => $prompt,
            'levels' => CardIntensity::upTo($maximum),
            'remainingCount' => count($this->remainingIds) + ($this->currentPromptId === null ? 0 : 1),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'canSoften' => $prompt !== null && $prompt->intensity !== CardIntensity::Suave,
        ]);
    }

    private function draw(): void
    {
        $nextId = array_shift($this->remainingIds);

        if ($nextId === null) {
            $this->currentPromptId = null;
            $this->finished = true;

            return;
        }

        $this->currentPromptId = $nextId;
        $this->seenIds[] = $nextId;
        $this->finished = false;
    }

    private function sessionBlocksPlay(PlaySession $playSession): bool
    {
        $pass = request()->attributes->get('access_pass');

        if (! $pass instanceof AccessPass) {
            $pass = app(PassCookie::class)->current(request());
        }

        return $playSession->isPaused($pass) || $playSession->isDiscrete($pass);
    }
}
