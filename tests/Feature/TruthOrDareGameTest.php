<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\TruthOrDareGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TruthOrDareGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_truth_or_dare_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.truth-or-dare'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_prompt_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedTruthOrDare();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TruthOrDareGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('choose', 'verdad')
            ->assertSet('currentTurn', 1)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentPromptId', null)
            ->assertSet('currentTurn', 2);
    }

    public function test_finishing_the_last_prompts_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedTruthOrDare();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TruthOrDareGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('choose', 'verdad')
            ->call('complete')
            ->call('choose', 'reto')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabó verdad o reto');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'truth-intensity-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedTruthOrDare();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TruthOrDareGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->assertDontSee('Verdad intensa bloqueada.')
            ->call('start', CardIntensity::Suave->value)
            ->call('choose', 'verdad')
            ->assertSee('Verdad suave permitida.')
            ->assertDontSee('Verdad intensa bloqueada.');
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'truth-limits-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        [$truthDeck, $dareDeck] = $this->seedTruthOrDare();
        Prompt::factory()->forDeck($dareDeck)->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
            'body' => 'Reto con masaje que no debe salir.',
            'sort_order' => 2,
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

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(TruthOrDareGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('choose', 'reto')
            ->assertSee('Reto suave permitido.')
            ->assertDontSee('Reto con masaje que no debe salir.');

        $this->assertNotNull($truthDeck);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'truth-game-token-abcdefghijklmnopqrstuvwxyz';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    /**
     * @return array{0: GameDeck, 1: GameDeck}
     */
    private function seedTruthOrDare(): array
    {
        $game = Game::factory()->available()->create([
            'slug' => 'verdad-o-reto',
            'name' => 'Verdad o reto',
            'route_name' => 'games.truth-or-dare',
        ]);
        $truths = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'verdades',
            'name' => 'Verdades',
        ]);
        $dares = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'retos',
            'name' => 'Retos',
        ]);

        Prompt::factory()->forDeck($truths)->intensity(CardIntensity::Suave)->create([
            'body' => 'Verdad suave permitida.',
        ]);
        Prompt::factory()->forDeck($truths)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Verdad intensa bloqueada.',
        ]);
        Prompt::factory()->forDeck($dares)->intensity(CardIntensity::Suave)->create([
            'body' => 'Reto suave permitido.',
        ]);

        return [$truths, $dares];
    }
}
