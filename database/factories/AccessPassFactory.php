<?php

namespace Database\Factories;

use App\Models\AccessPass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AccessPass>
 */
class AccessPassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $paidAt = now();

        return [
            'token_hash' => hash('sha256', Str::random(64)),
            'email' => fake()->optional()->safeEmail(),
            'amount_cents' => 200,
            'currency' => 'EUR',
            'paid_at' => $paidAt,
            'expires_at' => $paidAt->copy()->addHours(24),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'paid_at' => now()->subHours(25),
            'expires_at' => now()->subHour(),
        ]);
    }

    public function withPlainToken(string $plainToken): static
    {
        return $this->state(fn (array $attributes): array => [
            'token_hash' => hash('sha256', $plainToken),
        ]);
    }
}
