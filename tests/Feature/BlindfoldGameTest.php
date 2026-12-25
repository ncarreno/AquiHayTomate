<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\BlindfoldGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class BlindfoldGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_blindfold_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.blindfold'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_challenge_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedBlindfold();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BlindfoldGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('playWithEyesClosed')
            ->assertSet('currentTurn', 1)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2);
    }

    public function test_finishing_the_last_challenge_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedBlindfold();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BlindfoldGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('playWithEyesClosed')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron los retos');
    }

    public function test_finishing_early_does_not_claim_the_deck_is_empty(): void
    {
        [$token] = $this->actingReadyToPlay();
        $deck = $this->seedBlindfold();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Segundo reto suave.',
            'sort_order' => 2,
        ]);
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BlindfoldGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('playWithEyesClosed')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('deckExhausted', false)
            ->assertSee('Habéis cerrado ojos vendados')
            ->assertDontSee('Se acabaron los retos');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'blindfold-intensity-token-abcdefghijklmnop';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedBlindfold();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BlindfoldGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->call('playWithEyesClosed')
            ->assertSee('Reto suave permitido.')
            ->assertDontSee('Reto intenso bloqueado.');
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'blindfold-limits-token-abcdefghijklmnopqrs';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedBlindfold();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Reto con venda que no debe salir.',
            'sort_order' => 2,
        ]);

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['venda'] = LimitChoice::No->value;

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BlindfoldGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertDontSee('Aceptamos la venda')
            ->call('playWithEyesClosed')
            ->assertSee('Reto suave permitido.')
            ->assertDontSee('Reto con venda que no debe salir.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedBlindfold();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BlindfoldGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('playWithEyesClosed')
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertFalse(Schema::hasTable('body_maps'));
        $this->assertDatabaseCount('prompts', 2);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'blindfold-game-token-abcdefghijklmnopqrstu';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedBlindfold(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'ojos-vendados',
            'name' => 'Ojos vendados',
            'route_name' => 'games.blindfold',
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
