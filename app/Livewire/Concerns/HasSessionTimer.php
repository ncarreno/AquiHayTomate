<?php

namespace App\Livewire\Concerns;

use App\Support\PlaySession;

trait HasSessionTimer
{
    public ?int $timerEndsAt = null;

    public int $remainingSeconds = 0;

    public bool $timerRunning = false;

    public bool $timerHeldByPause = false;

    public function syncTimer(): void
    {
        if (! $this->timerRunning || $this->timerEndsAt === null) {
            return;
        }

        $this->remainingSeconds = max(0, $this->timerEndsAt - now()->getTimestamp());

        if ($this->remainingSeconds === 0) {
            $this->timerRunning = false;
            $this->timerEndsAt = null;
            $this->onTimerFinished();
        }
    }

    public function timerFinished(): void
    {
        $this->syncTimer();
    }

    protected function startTimer(int $seconds): void
    {
        $seconds = max(1, $seconds);
        $this->remainingSeconds = $seconds;
        $this->timerEndsAt = now()->getTimestamp() + $seconds;
        $this->timerRunning = true;
        $this->timerHeldByPause = false;
    }

    protected function freezeTimer(): void
    {
        if (! $this->timerRunning || $this->timerEndsAt === null) {
            return;
        }

        $this->remainingSeconds = max(0, $this->timerEndsAt - now()->getTimestamp());
        $this->timerEndsAt = null;
        $this->timerRunning = false;
        $this->timerHeldByPause = $this->remainingSeconds > 0;
    }

    protected function resumeHeldTimer(): void
    {
        if (! $this->timerHeldByPause || $this->remainingSeconds <= 0) {
            $this->timerHeldByPause = false;

            return;
        }

        $this->timerEndsAt = now()->getTimestamp() + $this->remainingSeconds;
        $this->timerRunning = true;
        $this->timerHeldByPause = false;
    }

    protected function stopTimer(): void
    {
        $this->timerEndsAt = null;
        $this->remainingSeconds = 0;
        $this->timerRunning = false;
        $this->timerHeldByPause = false;
    }

    protected function syncTimerWithSession(): void
    {
        $playSession = app(PlaySession::class);

        if ($this->sessionBlocksPlay($playSession)) {
            $this->freezeTimer();

            return;
        }

        $this->resumeHeldTimer();
        $this->syncTimer();
    }

    abstract protected function onTimerFinished(): void;
}
