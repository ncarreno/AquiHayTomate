<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Models\Administrator;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_update_a_game_deck_and_prompt(): void
    {
        $game = Game::factory()->tomatoCards()->create();
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
        ]);
        $prompt = Prompt::factory()->forDeck($deck)->create([
            'body' => 'Texto original de la carta.',
        ]);

        $this->loginAsAdmin();

        $this->confirmAge()
            ->put(route('admin.games.update', $game), [
                'name' => 'Cartas de Tomate editadas',
                'category' => 'cartas',
                'description' => 'Descripción editada desde el panel.',
                'duration_minutes' => 25,
                'material' => null,
                'is_available' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.games.edit', $game));

        $this->confirmAge()
            ->put(route('admin.decks.update', [$game, $deck]), [
                'slug' => 'clasico',
                'name' => 'Clásico editado',
                'description' => 'Mazo editado.',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.decks.edit', [$game, $deck]));

        $this->confirmAge()
            ->put(route('admin.prompts.update', [$game, $deck, $prompt]), [
                'intensity' => CardIntensity::Suave->value,
                'body' => 'Miraros y deciros qué os apetece esta noche.',
                'limit_tags' => ['conversacion'],
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.decks.edit', [$game, $deck]));

        $this->assertSame('Cartas de Tomate editadas', $game->fresh()->name);
        $this->assertSame('Clásico editado', $deck->fresh()->name);
        $this->assertSame('Miraros y deciros qué os apetece esta noche.', $prompt->fresh()->body);
    }

    public function test_admin_cannot_save_a_prompt_with_forbidden_content(): void
    {
        $game = Game::factory()->tomatoCards()->create();
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
        ]);

        $this->loginAsAdmin();

        $this->confirmAge()
            ->from(route('admin.prompts.create', [$game, $deck]))
            ->post(route('admin.prompts.store', [$game, $deck]), [
                'intensity' => CardIntensity::Suave->value,
                'body' => 'Un reto con una persona menor de edad.',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.prompts.create', [$game, $deck]))
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Prompt::query()->count());
    }

    public function test_prompt_from_another_deck_returns_not_found(): void
    {
        $game = Game::factory()->tomatoCards()->create();
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'clasico',
        ]);
        $otherDeck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'previos',
        ]);
        $prompt = Prompt::factory()->forDeck($otherDeck)->create();

        $this->loginAsAdmin();

        $this->confirmAge()
            ->get(route('admin.prompts.edit', [$game, $deck, $prompt]))
            ->assertNotFound();
    }

    private function loginAsAdmin(): void
    {
        Administrator::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'testing-admin-password',
        ]);

        $this->confirmAge()
            ->post(route('admin.login.store'), [
                'email' => 'admin@example.com',
                'password' => 'testing-admin-password',
            ])
            ->assertRedirect(route('admin.games.index'));
    }
}
