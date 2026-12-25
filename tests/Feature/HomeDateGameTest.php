<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\HomeDateGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class HomeDateGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_date_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.home-date'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_phase_advances_the_date(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedHomeDate();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(HomeDateGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 45)
            ->assertSee('Ambiente suave permitido.')
            ->assertSet('durationMinutes', 45)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('phase', 'conversacion')
            ->assertSee('Conversación suave permitida.');
    }

    public function test_completing_the_last_phase_ends_the_date(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedHomeDate();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(HomeDateGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 90)
            ->call('complete')
            ->call('complete')
            ->call('complete')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('La cita en casa se ha cerrado')
            ->assertSee('Completasteis 4 pasos');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'homedate-intensity-token-abcdefghijklmnopq';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedHomeDate();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(HomeDateGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('chooseIntensity', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 60)
            ->assertSee('Ambiente suave permitido.')
            ->assertDontSee('Ambiente intenso bloqueado.');
    }

    public function test_phases_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'homedate-limits-token-abcdefghijklmnopqrs';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $decks = $this->seedHomeDate();
        Prompt::factory()->forDeck($decks['ambiente'])->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
            'body' => 'Ambiente con masaje bloqueado.',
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
            ->test(HomeDateGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 45)
            ->assertSee('Ambiente suave permitido.')
            ->assertDontSee('Ambiente con masaje bloqueado.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedHomeDate();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(HomeDateGame::class)
            ->call('chooseIntensity', CardIntensity::Suave->value)
            ->call('start', 45)
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 5);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'homedate-game-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    /**
     * @return array<string, GameDeck>
     */
    private function seedHomeDate(): array
    {
        $game = Game::factory()->available()->create([
            'slug' => 'cita-en-casa',
            'name' => 'Cita en casa',
            'route_name' => 'games.home-date',
        ]);

        $decks = [];
        foreach ([
            'ambiente' => 'Ambiente suave permitido.',
            'conversacion' => 'Conversación suave permitida.',
            'juego' => 'Juego suave permitido.',
            'cierre' => 'Cierre suave permitido.',
        ] as $slug => $body) {
            $decks[$slug] = GameDeck::factory()->create([
                'game_id' => $game->id,
                'slug' => $slug,
                'name' => ucfirst($slug),
            ]);
            Prompt::factory()->forDeck($decks[$slug])->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
                'body' => $body,
            ]);
        }

        Prompt::factory()->forDeck($decks['ambiente'])->intensity(CardIntensity::Intenso)->create([
            'body' => 'Ambiente intenso bloqueado.',
        ]);

        return $decks;
    }
}
