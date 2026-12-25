<?php

namespace Tests\Feature;

use App\Enums\PlayMode;
use App\Livewire\RoomLobby;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\Room;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TwoDevicesLobbyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lobby_unlocks_two_device_games_after_consent(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'two-devices-lobby-token-abcdefghijklmnop';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        $this->get(route('lobby'))
            ->assertOk()
            ->assertSee(route('rooms.lobby'), false)
            ->assertSee(route('games.secret-challenges'), false)
            ->assertSee(route('games.sealed-message'), false)
            ->assertSee(route('games.accompanied-call'), false)
            ->assertSee('Sala con código')
            ->assertSee('Retos secretos')
            ->assertSee('Mensaje sellado')
            ->assertSee('Videollamada acompañada');

        $this->assertTrue(Game::query()->where('slug', 'sala-con-codigo')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'mensaje-sellado')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'videollamada-acompanada')->where('is_available', true)->exists());
    }

    public function test_two_devices_mode_can_create_or_join_a_room(): void
    {
        $hostToken = 'two-devices-create-token-abcdefghijklmn';
        $guestToken = 'two-devices-join-token-abcdefghijklmnop';
        $hostPass = AccessPass::factory()->withPlainToken($hostToken)->create();
        $guestPass = AccessPass::factory()->withPlainToken($guestToken)->create();

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->assertSee('Crear una sala')
            ->call('create')
            ->assertHasNoErrors();

        $room = Room::query()->firstOrFail();

        $this->becomeDevice($guestToken, $guestPass);

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $room->code)
            ->call('join')
            ->assertHasNoErrors();

        $this->assertTrue($room->fresh()?->hasGuest() ?? false);
        $this->get(route('rooms.lobby'))
            ->assertOk()
            ->assertSee($room->code)
            ->assertSee('Retos secretos');
    }
}
