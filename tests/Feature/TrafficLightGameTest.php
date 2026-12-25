<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\TrafficLightGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TrafficLightGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_traffic_light_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.traffic-light'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_green_prompt_draws_another_instruction(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedTrafficLight();

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TrafficLightGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSet('color', 'verde');

        $firstId = $component->get('currentPromptId');

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertNotSet('currentPromptId', $firstId);
    }

    public function test_timer_moves_from_green_to_yellow_and_finish_ends_the_game(): void
    {
        $this->freezeTime();
        [$token] = $this->actingReadyToPlay();
        $this->seedTrafficLight();

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TrafficLightGame::class)
            ->call('start', CardIntensity::Suave->value);

        $green = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertContains($green->body, ['Verde suave uno', 'Verde suave dos']);
        $component->assertSee($green->body);

        $this->travel(46)->seconds();

        $component
            ->call('timerFinished')
            ->assertSet('color', 'amarillo')
            ->assertSee('Amarillo suave')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSee('El semáforo se ha cerrado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'light-intensity-token-abcdefghijklmnopqrst';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedTrafficLight();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TrafficLightGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertDontSee('Verde intenso bloqueado');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertSame(CardIntensity::Suave, $prompt->intensity);
        $component->assertSee($prompt->body);
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'light-limits-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        [$green] = $this->seedTrafficLight();
        Prompt::factory()->forDeck($green)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Verde con venda bloqueado',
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

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TrafficLightGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertDontSee('Verde con venda bloqueado');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertNotContains('venda', $prompt->limit_tags ?? []);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'light-game-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    /**
     * @return array{0: GameDeck, 1: GameDeck, 2: GameDeck}
     */
    private function seedTrafficLight(): array
    {
        $game = Game::factory()->available()->create([
            'slug' => 'semaforo',
            'name' => 'Semáforo',
            'route_name' => 'games.traffic-light',
        ]);
        $green = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'verde', 'name' => 'Verde']);
        $yellow = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'amarillo', 'name' => 'Amarillo']);
        $red = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'rojo', 'name' => 'Rojo']);

        Prompt::factory()->forDeck($green)->intensity(CardIntensity::Suave)->create([
            'body' => 'Verde suave uno',
            'sort_order' => 1,
        ]);
        Prompt::factory()->forDeck($green)->intensity(CardIntensity::Suave)->create([
            'body' => 'Verde suave dos',
            'sort_order' => 2,
        ]);
        Prompt::factory()->forDeck($green)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Verde intenso bloqueado',
        ]);
        Prompt::factory()->forDeck($yellow)->intensity(CardIntensity::Suave)->create([
            'body' => 'Amarillo suave',
        ]);
        Prompt::factory()->forDeck($red)->intensity(CardIntensity::Suave)->create([
            'body' => 'Rojo suave',
        ]);

        return [$green, $yellow, $red];
    }
}
