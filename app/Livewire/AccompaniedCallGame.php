<?php

namespace App\Livewire;

use App\Enums\CardIntensity;
use App\Livewire\Concerns\RequiresRoomPlay;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use App\Support\RoomLounge;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Videollamada acompañada')]
class AccompaniedCallGame extends Component
{
    use RequiresRoomPlay;

    public function chooseIntensity(string $intensity, PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum)) {
            return;
        }

        $state = $roomLounge->liveState($room);
        $state['game'] = DeckEngine::ACCOMPANIED_CALL_SLUG;
        $state['intensity'] = $level->value;
        $state['phase'] = 'duration';
        $roomLounge->putLiveState($room, $state);
    }

    public function start(int $minutes, PlaySession $playSession, DeckEngine $deckEngine, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room) || ! $roomLounge->bothPresent($room)) {
            return;
        }

        if (! in_array($minutes, [1, 3, 5, 7], true)) {
            return;
        }

        $state = $roomLounge->liveState($room);
        $level = CardIntensity::tryFrom((string) ($state['intensity'] ?? ''));
        $game = $deckEngine->gameBySlug(DeckEngine::ACCOMPANIED_CALL_SLUG);

        if ($level === null || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'cartas');
        $ids = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);

        $state['prompt_ids'] = $ids;
        $state['phase'] = $ids === [] ? 'finished' : 'play';
        $state['finished'] = $ids === [];
        $state['timer_ends_at'] = now()->getTimestamp() + ($minutes * 60);
        $state['remaining_seconds'] = $minutes * 60;
        $state['timer_running'] = $ids !== [];
        $this->drawCard($state);
        $roomLounge->putLiveState($room, $state);
    }

    public function skip(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $this->advanceCard($playSession, $roomLounge, skipped: true);
    }

    public function complete(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $this->advanceCard($playSession, $roomLounge, skipped: false);
    }

    public function timerFinished(RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);
        $state = $roomLounge->liveState($room);
        $this->syncTimer($state);

        if (($state['phase'] ?? '') === 'play' && ! ($state['timer_running'] ?? false)) {
            $state['phase'] = 'timeup';
            $state['prompt_id'] = null;
        }

        $roomLounge->putLiveState($room, $state);
    }

    public function finish(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->emptyLiveState();
        $state['game'] = DeckEngine::ACCOMPANIED_CALL_SLUG;
        $state['phase'] = 'finished';
        $state['finished'] = true;
        $roomLounge->putLiveState($room, $state);
    }

    public function resetGame(RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);
        $roomLounge->putLiveState($room, $roomLounge->emptyLiveState());
    }

    public function syncFromRoom(): void
    {
        // Render reads the live room state.
    }

    public function render(PlaySession $playSession, RoomLounge $roomLounge): View
    {
        $room = $this->currentRoom($roomLounge);
        $state = $roomLounge->liveState($room);
        $blocked = $this->roomBlocksPlay($playSession, $roomLounge, $room) || $playSession->isPaused();
        $this->syncTimer($state);
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;
        $prompt = (! $blocked && is_numeric($state['prompt_id'] ?? null))
            ? Prompt::query()->find((int) $state['prompt_id'])
            : null;

        return view('livewire.accompanied-call-game', [
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused() || (bool) ($state['paused'] ?? false),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'bothPresent' => $roomLounge->bothPresent($room),
            'phase' => (string) ($state['phase'] ?? 'lobby'),
            'intensity' => $state['intensity'] ?? null,
            'finished' => (bool) ($state['finished'] ?? false),
            'card' => $prompt,
            'timerEndsAt' => $state['timer_ends_at'] ?? null,
            'remainingSeconds' => (int) ($state['remaining_seconds'] ?? 0),
            'timerRunning' => (bool) ($state['timer_running'] ?? false),
            'completedCount' => (int) ($state['completed_count'] ?? 0),
            'skippedCount' => (int) ($state['skipped_count'] ?? 0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function advanceCard(PlaySession $playSession, RoomLounge $roomLounge, bool $skipped): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->liveState($room);

        if (($state['phase'] ?? '') !== 'play') {
            return;
        }

        if ($skipped) {
            $state['skipped_count'] = ((int) ($state['skipped_count'] ?? 0)) + 1;
        } else {
            $state['completed_count'] = ((int) ($state['completed_count'] ?? 0)) + 1;
        }

        $state['turn'] = ((int) ($state['turn'] ?? 1)) === 1 ? 2 : 1;
        $this->drawCard($state);

        if (($state['prompt_id'] ?? null) === null) {
            $state['phase'] = 'finished';
            $state['finished'] = true;
            $state['timer_running'] = false;
        }

        $roomLounge->putLiveState($room, $state);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function drawCard(array &$state): void
    {
        $ids = is_array($state['prompt_ids'] ?? null) ? $state['prompt_ids'] : [];
        $nextId = array_shift($ids);
        $state['prompt_ids'] = array_values($ids);
        $state['prompt_id'] = is_numeric($nextId) ? (int) $nextId : null;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function syncTimer(array &$state): void
    {
        if (! ($state['timer_running'] ?? false) || ! is_numeric($state['timer_ends_at'] ?? null)) {
            return;
        }

        $state['remaining_seconds'] = max(0, ((int) $state['timer_ends_at']) - now()->getTimestamp());

        if ($state['remaining_seconds'] === 0) {
            $state['timer_running'] = false;
            $state['timer_ends_at'] = null;
        }
    }
}
