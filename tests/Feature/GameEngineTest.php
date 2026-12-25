<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\CardGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class GameEngineTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_card_game_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.cards'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'engine-intensity-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta suave permitida por el motor.',
        ]);
        Prompt::factory()->intensity(CardIntensity::Intenso)->create([
            'body' => 'Carta intensa bloqueada por el motor.',
        ]);

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertDontSee('Carta intensa bloqueada por el motor.')
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Carta suave permitida por el motor.')
            ->assertDontSee('Carta intensa bloqueada por el motor.');
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'engine-limits-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        Prompt::factory()->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Carta con venda que no debe salir.',
        ]);
        $allowed = Prompt::factory()->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
            'body' => 'Carta de conversación permitida.',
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
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Suave->value)
            ->assertSee($allowed->body)
            ->assertDontSee('Carta con venda que no debe salir.')
            ->assertSet('currentPromptId', $allowed->id)
            ->call('complete')
            ->assertSet('finished', true)
            ->assertDontSee('Carta con venda que no debe salir.');
    }

    public function test_maybe_limits_still_allow_matching_prompts(): void
    {
        $token = 'engine-maybe-token-abcdefghijklmnopqrstuvwxyz';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $prompt = Prompt::factory()->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Carta con venda marcada como quizá.',
        ]);

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Maybe->value;
        }

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Suave->value)
            ->assertSee($prompt->body)
            ->assertSet('currentPromptId', $prompt->id);
    }

    public function test_finishing_the_filtered_deck_ends_the_game(): void
    {
        $token = 'engine-finish-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        Prompt::factory()->intensity(CardIntensity::Medio)->create([
            'body' => 'Única carta media del mazo filtrado.',
        ]);

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Medio->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Medio->value)
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron las cartas');
    }

    public function test_closing_the_session_leaves_no_played_prompts_in_the_database(): void
    {
        $token = 'engine-privacy-token-abcdefghijklmnopqrstuvwx';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $prompt = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta que no debe quedar como jugada.',
        ]);

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Suave->value)
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_cards'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertFalse(Schema::hasTable('fantasies'));
        $this->assertFalse(Schema::hasTable('cards'));
        $this->assertTrue(Schema::hasTable('games'));
        $this->assertTrue(Schema::hasTable('game_decks'));
        $this->assertTrue(Schema::hasTable('prompts'));
        $this->assertDatabaseCount('prompts', 1);
        $this->assertDatabaseHas('prompts', [
            'id' => $prompt->id,
            'body' => 'Carta que no debe quedar como jugada.',
        ]);
        $this->assertSame(1, Game::query()->count());
    }
}
