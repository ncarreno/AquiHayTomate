<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Models\Card;
use App\Support\PassCookie;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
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

    public function boot(PassCookie $passCookie): void
    {
        if ($passCookie->current(request()) === null) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }
    }

    public function start(string $intensity): void
    {
        $level = CardIntensity::tryFrom($intensity);

        if ($level === null) {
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

    public function complete(): void
    {
        if ($this->currentCardId === null) {
            return;
        }

        $this->completedCount++;
        $this->draw();
    }

    public function skip(): void
    {
        if ($this->currentCardId === null) {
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

    public function render(): View
    {
        return view('livewire.card-game', [
            'card' => $this->currentCard(),
            'levels' => CardIntensity::cases(),
            'remainingCount' => count($this->remainingIds) + ($this->currentCardId === null ? 0 : 1),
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
}
