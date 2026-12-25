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
#[Title('Retos secretos')]
class SecretChallengesGame extends Component
{
    use RequiresRoomPlay;

    public function start(string $intensity, PlaySession $playSession, DeckEngine $deckEngine, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room) || ! $roomLounge->bothPresent($room)) {
            return;
        }

        $level = CardIntensity::tryFrom($intensity);
        $maximum = $playSession->maxIntensity();
        $game = $deckEngine->gameBySlug(DeckEngine::SECRET_CHALLENGES_SLUG);

        if ($level === null || $maximum === null || ! $level->isAllowedBy($maximum) || $game === null) {
            return;
        }

        $deck = $deckEngine->activeDeckBySlug($game, 'retos');
        $ids = $deck === null ? [] : $deckEngine->shuffledPromptIds($game, $level, $playSession, $deck);
        $state = $roomLounge->emptyLiveState();
        $state['game'] = DeckEngine::SECRET_CHALLENGES_SLUG;
        $state['intensity'] = $level->value;
        $state['prompt_ids'] = $ids;
        $state['phase'] = $ids === [] ? 'finished' : 'secret';
        $state['finished'] = $ids === [];
        $this->drawSecret($state, $deckEngine);
        $roomLounge->putLiveState($room, $state);
    }

    public function complete(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $this->reveal($playSession, $roomLounge, completed: true);
    }

    public function skip(PlaySession $playSession, RoomLounge $roomLounge): void
    {
        $this->reveal($playSession, $roomLounge, completed: false);
    }

    public function next(PlaySession $playSession, DeckEngine $deckEngine, RoomLounge $roomLounge): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->liveState($room);

        if (($state['phase'] ?? '') !== 'revealed') {
            return;
        }

        $state['turn'] = ((int) ($state['turn'] ?? 1)) === 1 ? 2 : 1;
        $state['phase'] = 'secret';
        $this->drawSecret($state, $deckEngine);

        if (($state['secret']['prompt_id'] ?? null) === null) {
            $state['phase'] = 'finished';
            $state['finished'] = true;
            $state['secret'] = $roomLounge->emptyLiveState()['secret'];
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
        $state['game'] = DeckEngine::SECRET_CHALLENGES_SLUG;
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
        $secret = is_array($state['secret'] ?? null) ? $state['secret'] : [];
        $actorSeat = (int) ($secret['actor_seat'] ?? 1);
        $revealed = (bool) ($secret['revealed'] ?? false);
        $body = is_string($secret['body'] ?? null) ? $secret['body'] : null;
        $maximum = $playSession->maxIntensity() ?? CardIntensity::Suave;

        return view('livewire.secret-challenges-game', [
            'levels' => CardIntensity::upTo($maximum),
            'paused' => $playSession->isPaused() || (bool) ($state['paused'] ?? false),
            'discrete' => $playSession->isDiscrete(),
            'sessionBlocked' => $blocked,
            'bothPresent' => $roomLounge->bothPresent($room),
            'phase' => (string) ($state['phase'] ?? 'lobby'),
            'intensity' => $state['intensity'] ?? null,
            'finished' => (bool) ($state['finished'] ?? false),
            'isActor' => $this->seat === $actorSeat,
            'revealed' => $revealed,
            'visibleChallenge' => $blocked ? null : (($revealed || $this->seat === $actorSeat) ? $body : null),
            'completedCount' => (int) ($state['completed_count'] ?? 0),
            'skippedCount' => (int) ($state['skipped_count'] ?? 0),
            'turnLabel' => $this->seatLabel($playSession, $actorSeat),
        ]);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function drawSecret(array &$state, DeckEngine $deckEngine): void
    {
        $ids = is_array($state['prompt_ids'] ?? null) ? $state['prompt_ids'] : [];
        $nextId = array_shift($ids);
        $state['prompt_ids'] = array_values($ids);
        $prompt = is_numeric($nextId) ? Prompt::query()->find((int) $nextId) : null;

        $state['secret'] = [
            'prompt_id' => $prompt?->id,
            'body' => $prompt?->body,
            'revealed' => false,
            'actor_seat' => (int) ($state['turn'] ?? 1),
        ];
        $state['prompt_id'] = $prompt?->id;
    }

    private function reveal(PlaySession $playSession, RoomLounge $roomLounge, bool $completed): void
    {
        $room = $this->currentRoom($roomLounge);

        if ($this->roomBlocksPlay($playSession, $roomLounge, $room)) {
            return;
        }

        $state = $roomLounge->liveState($room);
        $secret = is_array($state['secret'] ?? null) ? $state['secret'] : [];

        if (($state['phase'] ?? '') !== 'secret' || (int) ($secret['actor_seat'] ?? 0) !== $this->seat) {
            return;
        }

        $secret['revealed'] = true;
        $state['secret'] = $secret;
        $state['phase'] = 'revealed';

        if ($completed) {
            $state['completed_count'] = ((int) ($state['completed_count'] ?? 0)) + 1;
        } else {
            $state['skipped_count'] = ((int) ($state['skipped_count'] ?? 0)) + 1;
        }

        $roomLounge->putLiveState($room, $state);
    }

    private function seatLabel(PlaySession $playSession, int $seat): string
    {
        $name = $seat === 1 ? $playSession->partnerOne() : $playSession->partnerTwo();

        return $name ?: 'Persona '.$seat;
    }
}
