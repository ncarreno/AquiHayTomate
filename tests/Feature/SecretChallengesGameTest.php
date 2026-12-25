<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\PlayMode;
use App\Livewire\RoomLobby;
use App\Livewire\SecretChallengesGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Models\Room;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SecretChallengesGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_the_other_phone_does_not_see_the_secret_until_it_is_revealed(): void
    {
        $this->seedSecretChallenges();
        [$hostToken, $hostPass] = $this->pairTokens();
        [$guestToken, $guestPass] = $this->guestTokens();

        $this->openPairedRoom($hostToken, $hostPass, $guestToken, $guestPass);

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        session([config('game.room_membership_key') => [
            'room_id' => Room::query()->firstOrFail()->id,
            'session_id' => Room::query()->firstOrFail()->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SecretChallengesGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Reto secreto suave de prueba.');

        $this->becomeDevice($guestToken, $guestPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        session([config('game.room_membership_key') => [
            'room_id' => Room::query()->firstOrFail()->id,
            'session_id' => Room::query()->firstOrFail()->session_id,
            'seat' => 2,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(SecretChallengesGame::class)
            ->assertDontSee('Reto secreto suave de prueba.')
            ->assertSee('Tu pareja tiene un reto secreto');

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        session([config('game.room_membership_key') => [
            'room_id' => Room::query()->firstOrFail()->id,
            'session_id' => Room::query()->firstOrFail()->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SecretChallengesGame::class)
            ->call('complete');

        $this->becomeDevice($guestToken, $guestPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        session([config('game.room_membership_key') => [
            'room_id' => Room::query()->firstOrFail()->id,
            'session_id' => Room::query()->firstOrFail()->session_id,
            'seat' => 2,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(SecretChallengesGame::class)
            ->assertSee('Reto secreto suave de prueba.');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered(): void
    {
        $this->seedSecretChallenges();
        [$hostToken, $hostPass] = $this->pairTokens();
        [$guestToken, $guestPass] = $this->guestTokens();
        $this->openPairedRoom($hostToken, $hostPass, $guestToken, $guestPass);

        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);
        session([config('game.room_membership_key') => [
            'room_id' => Room::query()->firstOrFail()->id,
            'session_id' => Room::query()->firstOrFail()->session_id,
            'seat' => 1,
        ]]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(SecretChallengesGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertDontSee('Reto secreto intenso bloqueado.');
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function pairTokens(): array
    {
        $token = 'secret-host-token-abcdefghijklmnopqrstuvwxy';

        return [$token, AccessPass::factory()->withPlainToken($token)->create()];
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function guestTokens(): array
    {
        $token = 'secret-guest-token-abcdefghijklmnopqrstuvwx';

        return [$token, AccessPass::factory()->withPlainToken($token)->create()];
    }

    private function openPairedRoom(string $hostToken, AccessPass $hostPass, string $guestToken, AccessPass $guestPass): void
    {
        $this->becomeDevice($hostToken, $hostPass, [
            'mode' => PlayMode::TwoDevices->value,
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $hostToken])
            ->test(RoomLobby::class)
            ->call('create');

        $code = Room::query()->firstOrFail()->code;

        $this->becomeDevice($guestToken, $guestPass);
        Livewire::withCookies([config('game.cookie_name') => $guestToken])
            ->test(RoomLobby::class)
            ->set('code', $code)
            ->call('join');
    }

    private function seedSecretChallenges(): void
    {
        $game = Game::factory()->available()->create([
            'slug' => 'retos-secretos',
            'name' => 'Retos secretos',
            'route_name' => 'games.secret-challenges',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'retos',
            'name' => 'Retos',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Reto secreto suave de prueba.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Reto secreto intenso bloqueado.',
        ]);
    }
}
