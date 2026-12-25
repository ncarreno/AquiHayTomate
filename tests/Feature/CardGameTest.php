<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Livewire\CardGame;
use App\Models\AccessPass;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CardGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_card_game_page_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.cards'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_starting_a_level_shows_the_first_card(): void
    {
        [$token] = $this->actingReadyToPlay();
        $prompt = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Miraros a los ojos durante un minuto.',
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Suave->value)
            ->assertSee($prompt->body)
            ->assertSet('currentPromptId', $prompt->id);
    }

    public function test_skipping_a_card_advances_the_deck(): void
    {
        [$token] = $this->actingReadyToPlay();
        $first = Prompt::factory()->intensity(CardIntensity::Medio)->create([
            'body' => 'Primera carta de prueba.',
            'sort_order' => 1,
        ]);
        $second = Prompt::factory()->intensity(CardIntensity::Medio)->create([
            'body' => 'Segunda carta de prueba.',
            'sort_order' => 2,
        ]);

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Medio->value);

        $firstShownId = $component->get('currentPromptId');

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertNotSet('currentPromptId', $firstShownId);

        $this->assertContains($firstShownId, [$first->id, $second->id]);
    }

    public function test_softening_a_card_shows_a_lower_intensity_prompt(): void
    {
        [$token] = $this->actingReadyToPlay();
        Prompt::factory()->intensity(CardIntensity::Medio)->create([
            'body' => 'Carta media que se puede suavizar.',
        ]);
        $softer = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta suave de recambio.',
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Medio->value)
            ->assertSee('Suavizar')
            ->call('soften')
            ->assertSee($softer->body)
            ->assertSet('currentPromptId', $softer->id)
            ->assertDontSee('Suavizar');
    }

    public function test_completing_the_last_card_finishes_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        Prompt::factory()->intensity(CardIntensity::Intenso)->create([
            'body' => 'Última carta de prueba.',
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Intenso->value)
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron las cartas');
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'card-game-token-abcdefghijklmnopqrstuvwxyz0123';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }
}
