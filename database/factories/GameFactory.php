<?php

namespace Database\Factories;

use App\Enums\PlayMode;
use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'name' => Str::title($name),
            'category' => 'cartas',
            'description' => fake()->sentence(),
            'duration_minutes' => 20,
            'material' => null,
            'supported_modes' => [PlayMode::Shared->value, PlayMode::TwoDevices->value],
            'route_name' => null,
            'is_available' => false,
            'sort_order' => 0,
        ];
    }

    public function tomatoCards(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slug' => 'cartas-de-tomate',
            'name' => 'Cartas de Tomate',
            'category' => 'cartas',
            'description' => 'Sacad cartas por mazo e intensidad. Se puede saltar, suavizar o parar cualquiera.',
            'duration_minutes' => 20,
            'route_name' => 'games.cards',
            'is_available' => true,
            'sort_order' => 1,
        ]);
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_available' => true,
        ]);
    }
}
