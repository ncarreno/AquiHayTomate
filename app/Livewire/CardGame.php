<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Models\AccessPass;
use App\Models\Card;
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

    public ?int $currentCardId = null;

    /** @var list<int> */
    public array $remainingIds = [];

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

    public function start(string $intensity, PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum)) {
            return;
        }

        $ids = Card::query()
            ->active()
            ->intensity($level)
            ->inRandomOrder()
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->intensity = $level->value;
        $this->remainingIds = $ids;
        $this->completedCount = 0;
        $this->skippedCount = 0;
        $this->finished = $ids === [];
        $this->currentCardId = null;

        $this->draw();
    }

    public function complete(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentCardId === null) {
            return;
        }

        $this->completedCount++;
        $this->draw();
    }

    public function skip(PlaySession $playSession): void
    {
        if ($this->sessionBlocksPlay($playSession) || $this->currentCardId === null) {
            return;
        }

        $this->skippedCount++;
        $this->draw();
    }

    public function resetGame(): void
    {
        $this->reset(['intensity', 'currentCardId', 'remainingIds', 'completedCount', 'skippedCount', 'finished']);
    }

    public function currentCard(): ?Card
    {
        if ($this->currentCardId === null) {
            return null;
        }

        return Card::query()->find($this->currentCardId);
    }

    public function render(PlaySession $playSession): View
    {
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $blocked = $this->sessionBlocksPlay($playSession);

        return view('livewire.card-game', [
            'card' => $blocked ? null : $this->currentCard(),
            'levels' => CardIntensity::upTo($maximum),
            'remainingCount' => count($this->remainingIds) + ($this->currentCardId === null ? 0 : 1),
            'paused' => $playSession->isPaused(),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
        ]);
    }

    private function draw(): void
    {
        $nextId = array_shift($this->remainingIds);

        if ($nextId === null) {
            $this->currentCardId = null;
            $this->finished = true;

            return;
        }

        $this->currentCardId = $nextId;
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
