<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\TomatoDiceGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TomatoDiceGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dice_game_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.dice'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_roll_draws_another_combination(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedDice();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TomatoDiceGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Acción suave')
            ->assertSee('Zona suave')
            ->assertSee('Duración suave')
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2)
            ->assertSee('Acción suave');
    }

    public function test_finishing_the_game_shows_the_end_screen(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedDice();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TomatoDiceGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSee('Habéis cerrado los dados');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'dice-intensity-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedDice();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TomatoDiceGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Acción suave')
            ->assertDontSee('Acción intensa bloqueada');
    }

    public function test_rolls_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'dice-limits-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        [, $zones] = $this->seedDice();
        Prompt::factory()->forDeck($zones)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'zona con venda bloqueada',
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
            ->test(TomatoDiceGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Zona suave')
            ->assertDontSee('zona con venda bloqueada');
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'dice-game-token-abcdefghijklmnopqrstuvwxyz1';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    /**
     * @return array{0: GameDeck, 1: GameDeck, 2: GameDeck}
     */
    private function seedDice(): array
    {
        $game = Game::factory()->available()->create([
            'slug' => 'dados-de-tomate',
            'name' => 'Dados de Tomate',
            'route_name' => 'games.dice',
        ]);
        $actions = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'accion', 'name' => 'Acción']);
        $zones = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'zona', 'name' => 'Zona']);
        $durations = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'duracion', 'name' => 'Duración']);

        Prompt::factory()->forDeck($actions)->intensity(CardIntensity::Suave)->create(['body' => 'Acción suave']);
        Prompt::factory()->forDeck($actions)->intensity(CardIntensity::Intenso)->create(['body' => 'Acción intensa bloqueada']);
        Prompt::factory()->forDeck($zones)->intensity(CardIntensity::Suave)->tagged(['besos'])->create(['body' => 'Zona suave']);
        Prompt::factory()->forDeck($durations)->intensity(CardIntensity::Suave)->create(['body' => 'Duración suave']);

        return [$actions, $zones, $durations];
    }
}
