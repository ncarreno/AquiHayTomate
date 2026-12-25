<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\DesireRouletteGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DesireRouletteGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_roulette_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.roulette'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_spin_clears_the_result(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedRoulette();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(DesireRouletteGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('confirmSectors')
            ->call('spin')
            ->assertNotSet('result', null)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('result', null)
            ->assertSet('currentTurn', 2);
    }

    public function test_finishing_the_roulette_clears_session_sectors(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedRoulette();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(DesireRouletteGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->set('newSector', 'Un deseo solo de esta sesión')
            ->call('addSector')
            ->assertSee('Un deseo solo de esta sesión')
            ->call('confirmSectors')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('sectors', [])
            ->assertSee('La ruleta se ha cerrado')
            ->assertDontSee('Un deseo solo de esta sesión');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_loaded(): void
    {
        $token = 'roulette-intensity-token-abcdefghijklmnopq';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedRoulette();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(DesireRouletteGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Sector suave uno')
            ->assertDontSee('Sector intenso bloqueado');
    }

    public function test_sectors_tagged_with_a_rejected_limit_are_not_loaded(): void
    {
        $token = 'roulette-limits-token-abcdefghijklmnopqrst';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedRoulette();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Sector con venda bloqueado',
            'sort_order' => 3,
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
            ->test(DesireRouletteGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Sector suave uno')
            ->assertDontSee('Sector con venda bloqueado');
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'roulette-game-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedRoulette(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'ruleta-de-deseos',
            'name' => 'Ruleta de deseos',
            'route_name' => 'games.roulette',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'sectores',
            'name' => 'Sectores',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Sector suave uno',
            'sort_order' => 1,
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Sector suave dos',
            'sort_order' => 2,
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Sector intenso bloqueado',
        ]);

        return $deck;
    }
}
