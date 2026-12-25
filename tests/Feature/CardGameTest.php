<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Livewire\CardGame;
use App\Models\AccessPass;
use App\Models\Card;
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
        $token = $this->actingWithPass();
        $card = Card::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Miraros a los ojos durante un minuto.',
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee($card->body)
            ->assertSet('currentCardId', $card->id);
    }

    public function test_skipping_a_card_advances_the_deck(): void
    {
        $token = $this->actingWithPass();
        $first = Card::factory()->intensity(CardIntensity::Medio)->create([
            'body' => 'Primera carta de prueba.',
            'sort_order' => 1,
        ]);
        $second = Card::factory()->intensity(CardIntensity::Medio)->create([
            'body' => 'Segunda carta de prueba.',
            'sort_order' => 2,
        ]);

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('start', CardIntensity::Medio->value);

        $firstShownId = $component->get('currentCardId');

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertNotSet('currentCardId', $firstShownId);

        $this->assertContains($firstShownId, [$first->id, $second->id]);
    }

    public function test_completing_the_last_card_finishes_the_game(): void
    {
        $token = $this->actingWithPass();
        Card::factory()->intensity(CardIntensity::Intenso)->create([
            'body' => 'Última carta de prueba.',
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('start', CardIntensity::Intenso->value)
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron las cartas');
    }

    private function actingWithPass(): string
    {
        $token = 'card-game-token-abcdefghijklmnopqrstuvwxyz0123';
        AccessPass::factory()->withPlainToken($token)->create();

        return $token;
    }
}
