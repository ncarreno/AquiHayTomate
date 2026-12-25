<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_checkout_requires_accepted_terms(): void
    {
        $this->confirmAge()
            ->from(route('checkout.show'))
            ->post(route('checkout.store'), [
                'email' => 'pareja@example.com',
            ])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors([
                'accept_terms' => 'Debes aceptar las condiciones para continuar.',
            ]);

        $this->assertSame(0, AccessPass::query()->count());
    }

    public function test_checkout_creates_a_twenty_four_hour_pass(): void
    {
        $this->freezeTime();

        $response = $this->confirmAge()
            ->post(route('checkout.store'), [
                'email' => 'pareja@example.com',
                'accept_terms' => '1',
            ]);

        $response->assertRedirect(route('lobby'));

        $pass = AccessPass::query()->first();

        $this->assertNotNull($pass);
        $this->assertSame('pareja@example.com', $pass->email);
        $this->assertSame(200, $pass->amount_cents);
        $this->assertTrue($pass->expires_at->equalTo($pass->paid_at->copy()->addHours(24)));
        $response->assertCookie(config('game.cookie_name'));
    }

    public function test_lobby_redirects_to_checkout_without_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('lobby'))
            ->assertRedirect(route('checkout.show'));
    }
}
