<?php

namespace Tests\Feature;

use App\Enums\PlayMode;
use App\Livewire\RoomLobby;
use App\Livewire\SealedMessageGame;
use App\Models\AccessPass;
use App\Models\Room;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SealedMessageGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_messages_open_only_when_both_press_and_stay_hidden_before(): void
    {
        [$hostToken, $hostPass] = $this->tokens('sealed-host-token-abcdefghijklmnopqrstuv');
        [$guestToken, $guestPass] = $this->tokens('sealed-guest-token-abcdefghijklmnopqrstu');

        $this->becomeDevice($hostToken, $hostPass, ['mode' => PlayMode::TwoDevices->value]);
        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create');

        $room = Room::query()->firstOrFail();

        $this->becomeDevice($guestToken, $guestPass);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $room->code)
            ->call('join');

        $this->becomeDevice($hostToken, $hostPass, ['mode' => PlayMode::TwoDevices->value]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SealedMessageGame::class)
            ->set('draft', 'Deseo sellado de la primera persona')
            ->call('seal')
            ->assertDontSee('Deseo sellado de la segunda persona');

        $this->becomeDevice($guestToken, $guestPass, ['mode' => PlayMode::TwoDevices->value]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 2,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(SealedMessageGame::class)
            ->assertDontSee('Deseo sellado de la primera persona')
            ->set('draft', 'Deseo sellado de la segunda persona')
            ->call('seal')
            ->assertDontSee('Deseo sellado de la primera persona')
            ->call('open')
            ->assertDontSee('Deseo sellado de la primera persona');

        $this->becomeDevice($hostToken, $hostPass, ['mode' => PlayMode::TwoDevices->value]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SealedMessageGame::class)
            ->call('open')
            ->assertSee('Deseo sellado de la primera persona')
            ->assertSee('Deseo sellado de la segunda persona');
    }

    public function test_sealed_text_is_escaped_in_the_page(): void
    {
        [$hostToken, $hostPass] = $this->tokens('sealed-xss-host-token-abcdefghijklmnopqr');
        [$guestToken, $guestPass] = $this->tokens('sealed-xss-guest-token-abcdefghijklmnopq');

        $this->becomeDevice($hostToken, $hostPass, ['mode' => PlayMode::TwoDevices->value]);
        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create');
        $room = Room::query()->firstOrFail();

        $this->becomeDevice($guestToken, $guestPass);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $room->code)
            ->call('join');

        $this->becomeDevice($hostToken, $hostPass, ['mode' => PlayMode::TwoDevices->value]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 1,
        ]]);
        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SealedMessageGame::class)
            ->set('draft', '<script>alert("xss")</script>')
            ->call('seal');

        $this->becomeDevice($guestToken, $guestPass, ['mode' => PlayMode::TwoDevices->value]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 2,
        ]]);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(SealedMessageGame::class)
            ->set('draft', 'Mensaje limpio de la segunda persona')
            ->call('seal')
            ->call('open');

        $this->becomeDevice($hostToken, $hostPass, ['mode' => PlayMode::TwoDevices->value]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SealedMessageGame::class)
            ->call('open')
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function tokens(string $token): array
    {
        return [$token, AccessPass::factory()->withPlainToken($token)->create()];
    }
}
