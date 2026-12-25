<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\NoHandsGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class NoHandsGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_no_hands_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.no-hands'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_challenge_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedNoHands();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NoHandsGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->assertSee('Reto suave permitido.')
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2);
    }

    public function test_completing_the_last_challenge_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedNoHands();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NoHandsGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Habéis cerrado Sin manos');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'nohands-intensity-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedNoHands();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NoHandsGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->assertSee('Reto suave permitido.')
            ->assertDontSee('Reto intenso bloqueado.');
    }

    public function test_challenges_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'nohands-limits-token-abcdefghijklmnopqrstu';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedNoHands();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['besos'])->create([
            'body' => 'Reto con besos que no debe salir.',
            'sort_order' => 2,
        ]);

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['besos'] = LimitChoice::No->value;

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NoHandsGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->assertSee('Reto suave permitido.')
            ->assertDontSee('Reto con besos que no debe salir.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedNoHands();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NoHandsGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 2);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'nohands-game-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedNoHands(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'sin-manos',
            'name' => 'Sin manos',
            'route_name' => 'games.no-hands',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'retos',
            'name' => 'Retos',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Reto suave permitido.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Reto intenso bloqueado.',
        ]);

        return $deck;
    }
}
