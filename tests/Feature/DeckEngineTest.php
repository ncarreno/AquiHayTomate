<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DeckEngineTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_shuffled_deck_excludes_prompts_above_the_maximum_intensity(): void
    {
        $pass = AccessPass::factory()->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $suave = Prompt::factory()->intensity(CardIntensity::Suave)->create();
        Prompt::factory()->intensity(CardIntensity::Intenso)->create();
        $game = Game::query()->where('slug', 'cartas-de-tomate')->firstOrFail();

        $ids = app(DeckEngine::class)->shuffledPromptIds(
            $game,
            CardIntensity::Suave,
            app(PlaySession::class),
        );

        $this->assertSame([$suave->id], $ids);
        $this->assertSame([], app(DeckEngine::class)->shuffledPromptIds(
            $game,
            CardIntensity::Intenso,
            app(PlaySession::class),
        ));
    }

    public function test_rejected_limit_tags_remove_matching_prompts_from_the_deck(): void
    {
        $pass = AccessPass::factory()->create();
        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['masaje'] = LimitChoice::No->value;

        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Medio->value,
            'limits' => $limits,
        ]);

        Prompt::factory()->intensity(CardIntensity::Suave)->tagged(['masaje'])->create();
        $allowed = Prompt::factory()->intensity(CardIntensity::Suave)->tagged(['besos'])->create();
        $game = Game::query()->where('slug', 'cartas-de-tomate')->firstOrFail();

        $ids = app(DeckEngine::class)->shuffledPromptIds(
            $game,
            CardIntensity::Suave,
            app(PlaySession::class),
        );

        $this->assertSame([$allowed->id], $ids);
    }

    public function test_shuffled_deck_can_be_limited_to_one_game_deck(): void
    {
        $pass = AccessPass::factory()->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $classic = Prompt::factory()->intensity(CardIntensity::Suave)->create();
        $thematicDeck = GameDeck::factory()->create([
            'game_id' => $classic->game_id,
            'slug' => 'previos',
            'name' => 'Previos',
            'sort_order' => 2,
        ]);
        $thematic = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'game_id' => $classic->game_id,
            'game_deck_id' => $thematicDeck->id,
        ]);
        $game = Game::query()->where('slug', 'cartas-de-tomate')->firstOrFail();

        $ids = app(DeckEngine::class)->shuffledPromptIds(
            $game,
            CardIntensity::Suave,
            app(PlaySession::class),
            $thematicDeck,
        );

        $this->assertSame([$thematic->id], $ids);
        $this->assertNotContains($classic->id, $ids);
    }
}
