<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\PlayMode;
use App\Livewire\AccompaniedCallGame;
use App\Livewire\RoomLobby;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Models\Room;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccompaniedCallGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_accompanied_call_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.accompanied-call'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_the_call_marks_cards_and_states_that_nothing_is_recorded(): void
    {
        $this->seedCallCards();
        $hostToken = 'call-host-token-abcdefghijklmnopqrstuvwx';
        $guestToken = 'call-guest-token-abcdefghijklmnopqrstuvw';
        $hostPass = AccessPass::factory()->withPlainToken($hostToken)->create();
        $guestPass = AccessPass::factory()->withPlainToken($guestToken)->create();

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create');
        $room = Room::query()->firstOrFail();

        $this->becomeDevice($guestToken, $guestPass);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $room->code)
            ->call('join');

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        session([config('game.room_membership_key') => [
            'room_id' => $room->id,
            'session_id' => $room->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(AccompaniedCallGame::class)
            ->assertSee('No graba vídeo, audio ni la llamada.')
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->assertSee('Carta suave de videollamada.')
            ->assertDontSee('Carta intensa bloqueada.');
    }

    private function seedCallCards(): void
    {
        $game = Game::factory()->available()->create([
            'slug' => 'videollamada-acompanada',
            'name' => 'Videollamada acompañada',
            'route_name' => 'games.accompanied-call',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'cartas',
            'name' => 'Cartas',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta suave de videollamada.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Carta intensa bloqueada.',
        ]);
    }
}
