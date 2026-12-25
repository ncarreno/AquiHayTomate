<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\PlayMode;
use App\Enums\RoomStatus;
use App\Livewire\RoomLobby;
use App\Livewire\SealedMessageGame;
use App\Models\AccessPass;
use App\Models\Room;
use App\Support\RoomLounge;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_room_lobby_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('rooms.lobby'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_secret_challenges_require_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.secret-challenges'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_a_code_does_not_open_another_couples_room(): void
    {
        [$hostToken, $hostPass] = $this->readyHost('room-host-a-token-abcdefghijklmnopqrstuv');
        [$guestToken, $guestPass] = $this->readyGuest('room-guest-a-token-abcdefghijklmnopqrstu');
        [$otherToken, $otherPass] = $this->readyHost('room-host-b-token-abcdefghijklmnopqrstuv');

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create')
            ->assertHasNoErrors();

        $roomA = Room::query()->firstOrFail();

        $this->becomeDevice($guestToken, $guestPass);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $roomA->code)
            ->call('join')
            ->assertHasNoErrors();

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(SealedMessageGame::class)
            ->set('draft', 'Deseo privado de la pareja A')
            ->call('seal');

        $this->becomeDevice($otherToken, $otherPass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $otherToken])
            ->test(RoomLobby::class)
            ->call('create')
            ->assertHasNoErrors();

        $roomB = Room::query()->where('code', '!=', $roomA->code)->firstOrFail();

        $this->assertNotSame($roomA->code, $roomB->code);

        Livewire::withCookies([config('game.cookie_name') => $otherToken])
            ->test(RoomLobby::class)
            ->set('code', $roomA->code)
            ->call('join')
            ->assertHasErrors(['code']);

        $this->get(route('games.sealed-message'))
            ->assertOk()
            ->assertDontSee('Deseo privado de la pareja A');

        $this->assertSame($roomB->id, session(config('game.room_membership_key'))['room_id']);
    }

    public function test_closing_the_room_leaves_no_intimate_texts(): void
    {
        [$hostToken, $hostPass] = $this->readyHost('room-close-host-token-abcdefghijklmnopqr');
        [$guestToken, $guestPass] = $this->readyGuest('room-close-guest-token-abcdefghijklmnopq');

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create');

        $room = Room::query()->firstOrFail();
        $sessionId = $room->session_id;

        $this->becomeDevice($guestToken, $guestPass);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $room->code)
            ->call('join');

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(SealedMessageGame::class)
            ->set('draft', 'Fantasía sellada que no debe persistir')
            ->call('seal');

        $this->assertNotNull(Cache::get('room:'.$sessionId.':live'));

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->call('closeRoom')
            ->assertRedirect(route('lobby'));

        $room->refresh();

        $this->assertSame(RoomStatus::Closed, $room->status);
        $this->assertNull(Cache::get('room:'.$sessionId.':live'));
        $this->assertNull(Cache::get('room:'.$sessionId.':consent'));
        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('fantasies'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertFalse(Schema::hasTable('sealed_messages'));
        $this->assertStringNotContainsString(
            'Fantasía sellada que no debe persistir',
            json_encode($room->fresh()?->getAttributes()) ?: '',
        );
        $this->assertDatabaseMissing('prompts', [
            'body' => 'Fantasía sellada que no debe persistir',
        ]);
    }

    public function test_room_member_can_authorize_the_private_broadcast_channel(): void
    {
        [$hostToken, $hostPass] = $this->readyHost('room-broadcast-host-token-abcdefghijkl');
        [$otherToken, $otherPass] = $this->readyHost('room-broadcast-other-token-abcdefghijk');

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create');

        $room = Room::query()->firstOrFail();

        $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-rooms.'.$room->id,
        ])->assertOk();

        $this->becomeDevice($otherToken, $otherPass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-rooms.'.$room->id,
        ])->assertForbidden();
    }

    public function test_creating_rooms_is_rate_limited(): void
    {
        [$token, $pass] = $this->readyHost('room-rate-limit-token-abcdefghijklmnopqrs');

        $this->becomeDevice($token, $pass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        for ($i = 0; $i < 6; $i++) {
            app(RoomLounge::class)->close();
            Livewire::withCookies([config('game.cookie_name') => $token])
                ->test(RoomLobby::class)
                ->call('create')
                ->assertHasNoErrors();
        }

        app(RoomLounge::class)->close();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoomLobby::class)
            ->call('create')
            ->assertHasErrors(['room']);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function readyHost(string $token): array
    {
        return [$token, AccessPass::factory()->withPlainToken($token)->create()];
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function readyGuest(string $token): array
    {
        return [$token, AccessPass::factory()->withPlainToken($token)->create()];
    }
}
