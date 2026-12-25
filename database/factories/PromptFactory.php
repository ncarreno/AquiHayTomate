<?php

namespace Database\Factories;

use App\Enums\CardIntensity;
use App\Enums\PlayMode;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prompt>
 */
class PromptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => function (): int {
                return $this->tomatoCardsGame()->id;
            },
            'game_deck_id' => function (array $attributes): int {
                $gameId = (int) $attributes['game_id'];

                return GameDeck::query()->firstOrCreate(
                    [
                        'game_id' => $gameId,
                        'slug' => 'clasico',
                    ],
                    [
                        'name' => 'Clásico',
                        'description' => 'Mazo base del juego.',
                        'is_active' => true,
                        'sort_order' => 1,
                    ],
                )->id;
            },
            'intensity' => CardIntensity::Suave,
            'body' => fake()->sentence(),
            'limit_tags' => [],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function intensity(CardIntensity $intensity): static
    {
        return $this->state(fn (array $attributes): array => [
            'intensity' => $intensity,
        ]);
    }

    /**
     * @param  list<string>  $tags
     */
    public function tagged(array $tags): static
    {
        return $this->state(fn (array $attributes): array => [
            'limit_tags' => $tags,
        ]);
    }

    public function forDeck(GameDeck $deck): static
    {
        return $this->state(fn (array $attributes): array => [
            'game_id' => $deck->game_id,
            'game_deck_id' => $deck->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    private function tomatoCardsGame(): Game
    {
        return Game::query()->firstOrCreate(
            ['slug' => 'cartas-de-tomate'],
            [
                'name' => 'Cartas de Tomate',
                'category' => 'cartas',
                'description' => 'Sacad cartas por mazo e intensidad. Se puede saltar, suavizar o parar cualquiera.',
                'duration_minutes' => 20,
                'material' => null,
                'supported_modes' => [PlayMode::Shared->value, PlayMode::TwoDevices->value],
                'route_name' => 'games.cards',
                'is_available' => true,
                'sort_order' => 1,
            ],
        );
    }
}
