<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_invites_the_couple_to_activate_a_pass(): void
    {
        $this->confirmAge()
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Activar pase de 24 horas')
            ->assertSee('2,00 €');
    }

    public function test_home_offers_to_continue_when_a_pass_is_active(): void
    {
        $token = 'plain-pass-token-for-home-test-1234567890';
        AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Seguir jugando');
    }
}
