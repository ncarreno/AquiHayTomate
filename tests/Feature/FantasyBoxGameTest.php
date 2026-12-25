<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\FantasyBoxGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class FantasyBoxGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_fantasy_box_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.fantasy-box'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_during_play_advances_the_match(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFantasyBox();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FantasyBoxGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->set('draft', 'Fantasía compartida de prueba')
            ->call('addFantasy')
            ->call('finishWriting')
            ->set('draft', 'Otra fantasía de la segunda persona')
            ->call('addFantasy')
            ->call('finishWriting')
            ->call('vote', 0, true)
            ->call('vote', 1, true)
            ->call('finishVoting')
            ->call('vote', 0, true)
            ->call('vote', 1, false)
            ->call('finishVoting')
            ->assertSee('Fantasía compartida de prueba')
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('finished', true);
    }

    public function test_finishing_the_box_clears_written_fantasies(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFantasyBox();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FantasyBoxGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->set('draft', 'Texto que no debe quedar')
            ->call('addFantasy')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('fantasiesOne', [])
            ->assertDontSee('Texto que no debe quedar')
            ->assertSee('La caja se ha vaciado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_loaded(): void
    {
        $token = 'fantasy-intensity-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedFantasyBox();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FantasyBoxGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Sugerencia suave permitida.')
            ->assertDontSee('Sugerencia intensa bloqueada.');
    }

    public function test_suggestions_tagged_with_a_rejected_limit_are_not_loaded(): void
    {
        $token = 'fantasy-limits-token-abcdefghijklmnopqrstu';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedFantasyBox();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Sugerencia con venda bloqueada.',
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
            ->test(FantasyBoxGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Sugerencia suave permitida.')
            ->assertDontSee('Sugerencia con venda bloqueada.');
    }

    public function test_closing_the_session_leaves_no_written_fantasies(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFantasyBox();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FantasyBoxGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->set('draft', 'Fantasía privada que no debe persistir')
            ->call('addFantasy')
            ->call('finishWriting');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('fantasies'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseMissing('prompts', [
            'body' => 'Fantasía privada que no debe persistir',
        ]);
        $this->assertDatabaseCount('prompts', 2);
    }

    public function test_fantasy_text_is_escaped_in_the_page(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFantasyBox();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FantasyBoxGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->set('draft', '<script>alert("xss")</script>')
            ->call('addFantasy')
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'fantasy-game-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedFantasyBox(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'caja-de-fantasias',
            'name' => 'Caja de fantasías',
            'route_name' => 'games.fantasy-box',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'sugerencias',
            'name' => 'Sugerencias',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
            'body' => 'Sugerencia suave permitida.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Sugerencia intensa bloqueada.',
        ]);

        return $deck;
    }
}
