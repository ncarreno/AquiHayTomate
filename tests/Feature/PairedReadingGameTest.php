<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\PairedReadingGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PairedReadingGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_paired_reading_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.paired-reading'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_fragment_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedPairedReading();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(PairedReadingGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->assertSee('Fragmento suave permitido.')
            ->assertSet('currentTurn', 1)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2);
    }

    public function test_completing_the_last_fragment_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedPairedReading();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(PairedReadingGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron los fragmentos');
    }

    public function test_finishing_early_does_not_claim_the_deck_is_empty(): void
    {
        [$token] = $this->actingReadyToPlay();
        $deck = $this->seedPairedReading();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
            'body' => 'Segundo fragmento suave.',
            'sort_order' => 2,
        ]);
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(PairedReadingGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('deckExhausted', false)
            ->assertSee('Habéis cerrado la lectura a dos')
            ->assertDontSee('Se acabaron los fragmentos');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'reading-intensity-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedPairedReading();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(PairedReadingGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->assertSee('Fragmento suave permitido.')
            ->assertDontSee('Fragmento intenso bloqueado.');
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'reading-limits-token-abcdefghijklmnopqrstu';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedPairedReading();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['conversacion', 'venda'])->create([
            'body' => 'Fragmento con venda que no debe salir.',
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
            ->test(PairedReadingGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->assertSee('Fragmento suave permitido.')
            ->assertDontSee('Fragmento con venda que no debe salir.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedPairedReading();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(PairedReadingGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('accept')
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 2);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'reading-game-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedPairedReading(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'lectura-a-dos',
            'name' => 'Lectura a dos',
            'route_name' => 'games.paired-reading',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'fragmentos',
            'name' => 'Fragmentos',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['conversacion'])->create([
            'body' => 'Fragmento suave permitido.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->tagged(['conversacion'])->create([
            'body' => 'Fragmento intenso bloqueado.',
        ]);

        return $deck;
    }
}
