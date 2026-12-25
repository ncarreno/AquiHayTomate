<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\AccessPass;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('??##??')),
            'session_id' => (string) Str::uuid(),
            'status' => RoomStatus::Waiting,
            'host_pass_id' => AccessPass::factory(),
            'guest_pass_id' => null,
            'expires_at' => now()->addHours(24),
        ];
    }

    public function playing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RoomStatus::Playing,
            'guest_pass_id' => AccessPass::factory(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RoomStatus::Closed,
        ]);
    }
}
