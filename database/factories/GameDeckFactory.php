<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\GameDeck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameDeck>
 */
class GameDeckFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'slug' => 'clasico',
            'name' => 'Clásico',
            'description' => 'Mazo base del juego.',
            'is_active' => true,
            'sort_order' => 1,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
