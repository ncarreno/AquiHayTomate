<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\BodyMapGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class BodyMapGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_body_map_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.body-map'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_zone_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedBodyMap();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BodyMapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Zona suave permitida.')
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2);
    }

    public function test_marking_the_last_zone_ends_the_game_and_clears_the_map(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedBodyMap();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BodyMapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('mark', 'mas')
            ->assertSet('finished', true)
            ->assertSet('marks', [])
            ->assertSee('El mapa se ha borrado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'bodymap-intensity-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedBodyMap();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BodyMapGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Zona suave permitida.')
            ->assertDontSee('Zona intensa bloqueada.');
    }

    public function test_zones_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'bodymap-limits-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedBodyMap();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
            'body' => 'Zona con masaje que no debe salir.',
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
            ->test(BodyMapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Zona suave permitida.')
            ->assertDontSee('Zona con masaje que no debe salir.');
    }

    public function test_closing_the_session_leaves_no_body_map(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedBodyMap();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(BodyMapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('mark', 'asi');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('body_maps'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 2);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'bodymap-game-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedBodyMap(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'mapa-del-cuerpo',
            'name' => 'Mapa del cuerpo',
            'route_name' => 'games.body-map',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'zonas',
            'name' => 'Zonas',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['besos'])->create([
            'body' => 'Zona suave permitida.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Zona intensa bloqueada.',
        ]);

        return $deck;
    }
}
