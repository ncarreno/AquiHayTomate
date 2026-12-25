<?php

namespace App\Livewire;

use App\Livewire\Concerns\RequiresRoomPlay;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use App\Support\RoomLounge;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Mensaje sellado')]
class SealedMessageGame extends Component
{
    use RequiresRoomPlay;

    public string $draft = '';

    public function seal(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room) || ! $roomLounge->bothPresent($room)) {
            return;
        }

        $text = $this->normalizedText($this->draft);

        if ($text === null) {
            $this->addError('draft', 'Escribid un deseo de esta sesión.');

            return;
        }

        $state = $roomLounge->liveState($room);
        $state['game'] = DeckEngine::SEALED_MESSAGE_SLUG;
        $state['phase'] = 'sealed';
        $sealed = is_array($state['sealed'] ?? null) ? $state['sealed'] : $roomLounge->emptyLiveState()['sealed'];

        if ($this->seat === 1) {
            $sealed['one'] = $text;
            $sealed['one_ready'] = true;
        } else {
            $sealed['two'] = $text;
            $sealed['two_ready'] = true;
        }

        $state['sealed'] = $sealed;
        $this->draft = '';
        $roomLounge->putLiveState($room, $state);
    }

    public function open(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->liveState($room);
        $sealed = is_array($state['sealed'] ?? null) ? $state['sealed'] : [];

        if (! ($sealed['one_ready'] ?? false) || ! ($sealed['two_ready'] ?? false)) {
            return;
        }

        if ($this->seat === 1) {
            $sealed['one_open'] = true;
        } else {
            $sealed['two_open'] = true;
        }

        if (($sealed['one_open'] ?? false) && ($sealed['two_open'] ?? false)) {
            $sealed['opened'] = true;
            $state['phase'] = 'opened';
            $state['completed_count'] = ((int) ($state['completed_count'] ?? 0)) + 1;
        }

        $state['sealed'] = $sealed;
        $roomLounge->putLiveState($room, $state);
    }

    public function nextRound(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->liveState($room);

        if (! (($state['sealed']['opened'] ?? false) === true)) {
            return;
        }

        $completed = (int) ($state['completed_count'] ?? 0);
        $state = $roomLounge->emptyLiveState();
        $state['game'] = DeckEngine::SEALED_MESSAGE_SLUG;
        $state['phase'] = 'write';
        $state['completed_count'] = $completed;
        $this->draft = '';
        $roomLounge->putLiveState($room, $state);
    }

    public function finish(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->emptyLiveState();
        $state['game'] = DeckEngine::SEALED_MESSAGE_SLUG;
        $state['phase'] = 'finished';
        $state['finished'] = true;
        $this->draft = '';
        $roomLounge->putLiveState($room, $state);
    }

    public function resetGame(RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);
        $this->draft = '';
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
        $sealed = is_array($state['sealed'] ?? null) ? $state['sealed'] : [];
        $opened = (bool) ($sealed['opened'] ?? false);
        $myReady = $this->seat === 1 ? (bool) ($sealed['one_ready'] ?? false) : (bool) ($sealed['two_ready'] ?? false);
        $myOpen = $this->seat === 1 ? (bool) ($sealed['one_open'] ?? false) : (bool) ($sealed['two_open'] ?? false);

        return view('livewire.sealed-message-game', [
            'paused' => $playSession->isPaused() || (bool) ($state['paused'] ?? false),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'bothPresent' => $roomLounge->bothPresent($room),
            'phase' => (string) ($state['phase'] ?? 'lobby'),
            'finished' => (bool) ($state['finished'] ?? false),
            'myReady' => $myReady,
            'myOpen' => $myOpen,
            'bothReady' => (bool) ($sealed['one_ready'] ?? false) && (bool) ($sealed['two_ready'] ?? false),
            'opened' => $opened,
            'visibleMine' => $blocked ? null : ($this->seat === 1 ? ($sealed['one'] ?? null) : ($sealed['two'] ?? null)),
            'visibleOne' => $blocked || ! $opened ? null : ($sealed['one'] ?? null),
            'visibleTwo' => $blocked || ! $opened ? null : ($sealed['two'] ?? null),
            'completedCount' => (int) ($state['completed_count'] ?? 0),
        ]);
    }

    private function normalizedText(string $value): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if ($text === '' || mb_strlen($text) > 140) {
            return null;
        }

        return $text;
    }
}
