<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\YesListGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class YesListGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_yes_list_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.yes-list'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_match_clears_the_list_when_it_ends(): void
    {
        [$token] = $this->actingReadyToPlay();
        $prompt = $this->seedYesList();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(YesListGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('mark', $prompt->id, true)
            ->call('finishMarking')
            ->call('mark', $prompt->id, true)
            ->call('finishMarking')
            ->assertSee('Deseo suave permitido.')
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('finished', true)
            ->assertSet('matchIds', [])
            ->assertSee('La lista se ha borrado');
    }

    public function test_finishing_the_list_clears_marks(): void
    {
        [$token] = $this->actingReadyToPlay();
        $prompt = $this->seedYesList();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(YesListGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('mark', $prompt->id, true)
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('marksOne', [])
            ->assertSet('desireIds', [])
            ->assertSee('La lista se ha borrado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_loaded(): void
    {
        $token = 'yeslist-intensity-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedYesList();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(YesListGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Deseo suave permitido.')
            ->assertDontSee('Deseo intenso bloqueado.');
    }

    public function test_desires_tagged_with_a_rejected_limit_are_not_loaded(): void
    {
        $token = 'yeslist-limits-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedYesListDeck();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
            'body' => 'Deseo suave permitido.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
            'body' => 'Deseo con masaje bloqueado.',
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
            ->test(YesListGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Deseo suave permitido.')
            ->assertDontSee('Deseo con masaje bloqueado.');
    }

    public function test_closing_the_session_leaves_no_marks_or_matches(): void
    {
        [$token] = $this->actingReadyToPlay();
        $prompt = $this->seedYesList();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(YesListGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('mark', $prompt->id, true)
            ->call('finishMarking');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('yes_lists'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 2);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'yeslist-game-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedYesList(): Prompt
    {
        $deck = $this->seedYesListDeck();

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Deseo intenso bloqueado.',
        ]);

        return Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
            'body' => 'Deseo suave permitido.',
        ]);
    }

    private function seedYesListDeck(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'lista-de-sies',
            'name' => 'Lista de síes',
            'route_name' => 'games.yes-list',
        ]);

        return GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'deseos',
            'name' => 'Deseos',
        ]);
    }
}
