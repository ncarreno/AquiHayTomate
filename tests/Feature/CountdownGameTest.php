<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\CountdownGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CountdownGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_countdown_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.countdown'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_an_activity_draws_another_prompt(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedCountdown();

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CountdownGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1);

        $firstId = $component->get('activityPromptId');

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertNotSet('activityPromptId', $firstId);
    }

    public function test_timer_end_shows_the_agreed_limit(): void
    {
        $this->freezeTime();
        [$token] = $this->actingReadyToPlay();
        $this->seedCountdown();

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CountdownGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1);

        $activity = Prompt::query()->findOrFail($component->get('activityPromptId'));
        $this->assertContains($activity->body, ['Caricia suave uno', 'Caricia suave dos']);
        $component->assertSee($activity->body);

        $this->travel(61)->seconds();

        $component
            ->call('timerFinished')
            ->assertSet('timeUp', true)
            ->assertSee('Límite suave acordado.')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSee('La cuenta atrás se ha cerrado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'countdown-intensity-token-abcdefghijklmnop';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedCountdown();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CountdownGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('chooseIntensity', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->assertDontSee('Caricia intensa bloqueada.');

        $prompt = Prompt::query()->findOrFail($component->get('activityPromptId'));
        $this->assertSame(CardIntensity::Suave, $prompt->intensity);
        $component->assertSee($prompt->body);
    }

    public function test_activities_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'countdown-limits-token-abcdefghijklmnopqrs';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        [$activities] = $this->seedCountdown();
        Prompt::factory()->forDeck($activities)->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
            'body' => 'Caricia con masaje bloqueada.',
            'sort_order' => 3,
        ]);

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['masaje'] = LimitChoice::No->value;

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CountdownGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->assertDontSee('Caricia con masaje bloqueada.');

        $prompt = Prompt::query()->findOrFail($component->get('activityPromptId'));
        $this->assertNotContains('masaje', $prompt->limit_tags ?? []);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'countdown-game-token-abcdefghijklmnopqrstu';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    /**
     * @return array{0: GameDeck, 1: GameDeck}
     */
    private function seedCountdown(): array
    {
        $game = Game::factory()->available()->create([
            'slug' => 'cuenta-atras',
            'name' => 'Cuenta atrás',
            'route_name' => 'games.countdown',
        ]);
        $activities = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'caricias', 'name' => 'Caricias']);
        $limits = GameDeck::factory()->create(['game_id' => $game->id, 'slug' => 'limites', 'name' => 'Límites']);

        Prompt::factory()->forDeck($activities)->intensity(CardIntensity::Suave)->create([
            'body' => 'Caricia suave uno',
            'sort_order' => 1,
        ]);
        Prompt::factory()->forDeck($activities)->intensity(CardIntensity::Suave)->create([
            'body' => 'Caricia suave dos',
            'sort_order' => 2,
        ]);
        Prompt::factory()->forDeck($activities)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Caricia intensa bloqueada.',
        ]);
        Prompt::factory()->forDeck($limits)->intensity(CardIntensity::Suave)->create([
            'body' => 'Límite suave acordado.',
        ]);

        return [$activities, $limits];
    }
}
