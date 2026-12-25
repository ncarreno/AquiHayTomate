<?php

namespace Database\Factories;

use App\Models\PendingCheckout;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PendingCheckout>
 */
class PendingCheckoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'email' => fake()->optional()->safeEmail(),
            'amount_cents' => 200,
            'currency' => 'EUR',
            'status' => PendingCheckout::STATUS_PENDING,
            'sale_id' => null,
            'access_pass_id' => null,
            'resume_token' => null,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PendingCheckout::STATUS_PAID,
            'paid_at' => now(),
            'sale_id' => (string) fake()->numerify('########'),
        ]);
    }
}
