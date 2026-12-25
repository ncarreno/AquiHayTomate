<?php

namespace App\Support;

use App\Enums\PlayMode;
use App\Enums\RoomStatus;
use App\Events\RoomUpdated;
use App\Models\AccessPass;
use App\Models\Room;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RoomLounge
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function membershipKey(): string
    {
        return (string) config('game.room_membership_key');
    }

    public function current(): ?Room
    {
        $membership = $this->membership();

        if ($membership === null) {
            return null;
        }

        $room = Room::query()->find($membership['room_id']);

        if ($room === null || ! $room->isOpen() || $room->session_id !== $membership['session_id']) {
            $this->forgetMembership();

            return null;
        }

        return $room;
    }

    public function seat(): ?int
    {
        $seat = $this->membership()['seat'] ?? null;

        return in_array($seat, [1, 2], true) ? $seat : null;
    }

    public function isMember(Room $room): bool
    {
        $current = $this->current();

        return $current !== null && $current->id === $room->id;
    }

    public function create(AccessPass $pass, PlaySession $playSession): Room
    {
        $existing = $this->current();

        if ($existing !== null) {
            return $existing;
        }

        if (! $playSession->isReady($pass)) {
            abort(403, 'Completad el consentimiento antes de crear una sala.');
        }

        $room = DB::transaction(function () use ($pass): Room {
            return Room::query()->create([
                'code' => $this->uniqueCode(),
                'session_id' => (string) Str::uuid(),
                'status' => RoomStatus::Waiting,
                'host_pass_id' => $pass->id,
                'guest_pass_id' => null,
                'expires_at' => $pass->expires_at,
            ]);
        });

        $this->storeConsent($room, $playSession);
        $this->putLiveState($room, $this->emptyLiveState());
        $this->rememberMembership($room, 1);
        $this->broadcast($room);

        return $room;
    }

    public function join(string $code, AccessPass $pass, PlaySession $playSession): Room
    {
        $normalized = $this->normalizeCode($code);

        $room = DB::transaction(function () use ($normalized, $pass): Room {
            $room = Room::query()
                ->where('code', $normalized)
                ->lockForUpdate()
                ->first();

            if ($room === null || ! $room->isOpen()) {
                abort(404, 'Ese código no abre ninguna sala.');
            }

            $membership = $this->membership();

            if (is_array($membership) && (int) $membership['room_id'] === $room->id) {
                return $room;
            }

            if ($room->guest_pass_id !== null) {
                abort(403, 'Esa sala ya tiene a las dos personas.');
            }

            $room->forceFill([
                'guest_pass_id' => $pass->id,
                'status' => RoomStatus::Playing,
            ])->save();

            return $room->refresh();
        });

        $this->hydratePlaySession($playSession, $pass, $room);
        $this->rememberMembership($room, 2);
        $this->broadcast($room);

        return $room;
    }

    public function hydratePlaySession(PlaySession $playSession, ?AccessPass $pass = null, ?Room $room = null): void
    {
        $room ??= $this->current();
        $pass ??= app(PassCookie::class)->current(request());

        if ($room === null || ! $pass instanceof AccessPass) {
            return;
        }

        $consent = $this->consent($room);

        if ($consent === null) {
            return;
        }

        $playSession->start($pass, [
            'partner_one' => $consent['partner_one'] ?? null,
            'partner_two' => $consent['partner_two'] ?? null,
            'limits' => $consent['limits'] ?? [],
            'max_intensity' => (string) ($consent['max_intensity'] ?? ''),
            'safeword' => (string) ($consent['safeword'] ?? ''),
            'mode' => PlayMode::TwoDevices->value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function liveState(Room $room): array
    {
        $state = Cache::get($this->liveKey($room));

        return is_array($state) ? $state : $this->emptyLiveState();
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function putLiveState(Room $room, array $state): void
    {
        $state['version'] = ((int) ($state['version'] ?? 0)) + 1;
        Cache::put($this->liveKey($room), $state, $room->expires_at);
        $room->touch();
        $this->broadcast($room);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function consent(Room $room): ?array
    {
        $consent = Cache::get($this->consentKey($room));

        return is_array($consent) ? $consent : null;
    }

    public function close(?Room $room = null): void
    {
        $room ??= $this->current();

        if ($room === null) {
            $this->forgetMembership();

            return;
        }

        Cache::forget($this->liveKey($room));
        Cache::forget($this->consentKey($room));

        $room->forceFill([
            'status' => RoomStatus::Closed,
        ])->save();

        $this->forgetMembership();
        $this->broadcast($room);
    }

    public function pause(Room $room): void
    {
        $state = $this->liveState($room);
        $state['paused'] = true;
        $this->putLiveState($room, $state);
    }

    public function resume(Room $room): void
    {
        $state = $this->liveState($room);
        $state['paused'] = false;
        $this->putLiveState($room, $state);
    }

    public function isPaused(Room $room): bool
    {
        return (bool) ($this->liveState($room)['paused'] ?? false);
    }

    public function bothPresent(Room $room): bool
    {
        return $room->guest_pass_id !== null && $room->status === RoomStatus::Playing;
    }

    public function forgetMembership(): void
    {
        session()->forget($this->membershipKey());
    }

    /**
     * @return array<string, mixed>
     */
    public function emptyLiveState(): array
    {
        return [
            'version' => 0,
            'game' => null,
            'phase' => 'lobby',
            'turn' => 1,
            'paused' => false,
            'intensity' => null,
            'timer_ends_at' => null,
            'remaining_seconds' => 0,
            'timer_running' => false,
            'prompt_id' => null,
            'prompt_ids' => [],
            'secret' => [
                'prompt_id' => null,
                'body' => null,
                'revealed' => false,
                'actor_seat' => 1,
            ],
            'sealed' => [
                'one' => null,
                'two' => null,
                'one_ready' => false,
                'two_ready' => false,
                'opened' => false,
            ],
            'completed_count' => 0,
            'skipped_count' => 0,
            'finished' => false,
        ];
    }

    public function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', $code) ?? '');
    }

    private function storeConsent(Room $room, PlaySession $playSession): void
    {
        Cache::put($this->consentKey($room), [
            'partner_one' => $playSession->partnerOne(),
            'partner_two' => $playSession->partnerTwo(),
            'limits' => $playSession->limits(),
            'max_intensity' => $playSession->maxIntensity()?->value,
            'safeword' => $playSession->safeword(),
            'mode' => PlayMode::TwoDevices->value,
        ], $room->expires_at);
    }

    /**
     * @return array{room_id: int, session_id: string, seat: int}|null
     */
    private function membership(): ?array
    {
        $membership = session($this->membershipKey());

        if (! is_array($membership)) {
            return null;
        }

        $roomId = (int) ($membership['room_id'] ?? 0);
        $sessionId = $membership['session_id'] ?? null;
        $seat = (int) ($membership['seat'] ?? 0);

        if ($roomId < 1 || ! is_string($sessionId) || $sessionId === '' || ! in_array($seat, [1, 2], true)) {
            return null;
        }

        return [
            'room_id' => $roomId,
            'session_id' => $sessionId,
            'seat' => $seat,
        ];
    }

    private function rememberMembership(Room $room, int $seat): void
    {
        session([$this->membershipKey() => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => $seat,
        ]]);
    }

    private function uniqueCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (Room::query()->where('code', $code)->exists());

        return $code;
    }

    private function liveKey(Room $room): string
    {
        return 'room:'.$room->session_id.':live';
    }

    private function consentKey(Room $room): string
    {
        return 'room:'.$room->session_id.':consent';
    }

    private function broadcast(Room $room): void
    {
        try {
            RoomUpdated::dispatch($room);
        } catch (Throwable) {
            // Polling keeps the other phone in sync if Reverb is unavailable.
        }
    }
}
