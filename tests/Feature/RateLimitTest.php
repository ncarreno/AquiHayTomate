<?php

namespace Tests\Feature;

use App\Models\Administrator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_age_gate_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->from(route('age-gate.show'))
                ->post(route('age-gate.store'), []);
        }

        $this->from(route('age-gate.show'))
            ->post(route('age-gate.store'), [])
            ->assertStatus(429);
    }

    public function test_checkout_is_rate_limited(): void
    {
        $this->confirmAge();

        for ($attempt = 0; $attempt < 8; $attempt++) {
            $this->from(route('checkout.show'))
                ->post(route('checkout.store'), [
                    'accept_terms' => '1',
                ]);
        }

        $this->confirmAge()
            ->from(route('checkout.show'))
            ->post(route('checkout.store'), [
                'accept_terms' => '1',
            ])
            ->assertStatus(429);
    }

    public function test_admin_login_is_rate_limited(): void
    {
        Administrator::factory()->create([
            'email' => 'admin@example.com',
        ]);

        $this->confirmAge();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), [
                    'email' => 'admin@example.com',
                    'password' => 'clave-incorrecta',
                ]);
        }

        $this->confirmAge()
            ->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'admin@example.com',
                'password' => 'clave-incorrecta',
            ])
            ->assertStatus(429);
    }
}
