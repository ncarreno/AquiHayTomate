<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\ShortScenesGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ShortScenesGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_short_scenes_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.short-scenes'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_beat_advances_the_scene(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedShortScenes();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(ShortScenesGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('chooseScene', 'desconocidos')
            ->call('start', 5)
            ->assertSee('Paso suave de desconocidos.')
            ->assertSet('durationMinutes', 5)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2)
            ->assertSee('Segundo paso suave de desconocidos.');
    }

    public function test_completing_the_last_beat_ends_the_scene(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedShortScenes(beatCount: 1);
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(ShortScenesGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('chooseScene', 'desconocidos')
            ->call('start', 5)
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabó el guion');
    }

    public function test_finishing_early_does_not_claim_the_script_is_empty(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedShortScenes();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(ShortScenesGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('chooseScene', 'desconocidos')
            ->call('start', 7)
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('deckExhausted', false)
            ->assertSee('Habéis cerrado la escena')
            ->assertDontSee('Se acabó el guion');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'scenes-intensity-token-abcdefghijklmnopqrst';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedShortScenes();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(ShortScenesGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('chooseIntensity', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('chooseScene', 'desconocidos')
            ->call('start', 5)
            ->assertSee('Paso suave de desconocidos.')
            ->assertDontSee('Paso intenso bloqueado.');
    }

    public function test_rejected_massage_limit_hides_the_massage_scene(): void
    {
        $token = 'scenes-limits-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedShortScenes();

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
            ->test(ShortScenesGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->assertSee('Desconocidos')
            ->assertDontSee('Masaje profesional ficticio')
            ->call('chooseScene', 'masaje')
            ->assertSet('scene', null)
            ->call('chooseScene', 'desconocidos')
            ->call('start', 5)
            ->assertSee('Paso suave de desconocidos.')
            ->assertDontSee('Paso de masaje bloqueado.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedShortScenes();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(ShortScenesGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('chooseScene', 'desconocidos')
            ->call('start', 5)
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 4);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'scenes-game-token-abcdefghijklmnopqrstuvwx';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedShortScenes(int $beatCount = 2): Game
    {
        $game = Game::factory()->available()->create([
            'slug' => 'escenas-cortas',
            'name' => 'Escenas cortas',
            'route_name' => 'games.short-scenes',
        ]);
        $strangers = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'desconocidos',
            'name' => 'Desconocidos',
        ]);
        $massage = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'masaje',
            'name' => 'Masaje profesional ficticio',
            'sort_order' => 2,
        ]);

        Prompt::factory()->forDeck($strangers)->intensity(CardIntensity::Suave)->tagged(['roles'])->create([
            'body' => 'Paso suave de desconocidos.',
            'sort_order' => 1,
        ]);

        if ($beatCount > 1) {
            Prompt::factory()->forDeck($strangers)->intensity(CardIntensity::Suave)->tagged(['roles'])->create([
                'body' => 'Segundo paso suave de desconocidos.',
                'sort_order' => 2,
            ]);
        }

        Prompt::factory()->forDeck($strangers)->intensity(CardIntensity::Intenso)->tagged(['roles'])->create([
            'body' => 'Paso intenso bloqueado.',
        ]);
        Prompt::factory()->forDeck($massage)->intensity(CardIntensity::Suave)->tagged(['roles', 'masaje'])->create([
            'body' => 'Paso de masaje bloqueado.',
        ]);

        return $game;
    }
}
