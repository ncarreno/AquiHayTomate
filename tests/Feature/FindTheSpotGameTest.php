<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\FindTheSpotGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class FindTheSpotGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_find_the_spot_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.find-the-spot'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_hint_draws_another_prompt(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFindTheSpot();
        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FindTheSpotGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1);

        $firstId = $component->get('currentPromptId');

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertNotSet('currentPromptId', $firstId);
    }

    public function test_finishing_the_search_shows_the_end_screen(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFindTheSpot();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FindTheSpotGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSee('La búsqueda se ha cerrado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'findspot-intensity-token-abcdefghijklmnopq';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedFindTheSpot();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FindTheSpotGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('chooseIntensity', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->assertDontSee('Pista intensa bloqueada.');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertSame(CardIntensity::Suave, $prompt->intensity);
        $component->assertSee($prompt->body);
    }

    public function test_hints_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'findspot-limits-token-abcdefghijklmnopqrs';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedFindTheSpot();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Pista con venda bloqueada.',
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
            ->test(FindTheSpotGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->assertDontSee('Pista con venda bloqueada.');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertNotContains('venda', $prompt->limit_tags ?? []);
        $component->assertSee($prompt->body);
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedFindTheSpot();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(FindTheSpotGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 1)
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 3);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'findspot-game-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedFindTheSpot(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'encuentra-el-punto',
            'name' => 'Encuentra el punto',
            'route_name' => 'games.find-the-spot',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'pistas',
            'name' => 'Pistas',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Pista suave permitida.',
            'sort_order' => 1,
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->create([
            'body' => 'Pista suave segunda.',
            'sort_order' => 2,
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Pista intensa bloqueada.',
        ]);

        return $deck;
    }
}
