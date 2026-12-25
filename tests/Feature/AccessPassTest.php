<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AccessPassTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_resume_link_restores_an_active_pass(): void
    {
        $token = 'resume-token-abcdefghijklmnopqrstuvwxyz0123456789';
        AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->get(route('passes.resume', ['token' => $token]))
            ->assertRedirect(route('lobby'))
            ->assertCookie(config('game.cookie_name'));
    }

    public function test_expired_resume_link_returns_to_checkout(): void
    {
        $token = 'expired-token-abcdefghijklmnopqrstuvwxyz01234567';
        AccessPass::factory()->withPlainToken($token)->expired()->create();

        $this->confirmAge()
            ->get(route('passes.resume', ['token' => $token]))
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('payment');
    }

    public function test_expired_pass_cannot_open_the_lobby(): void
    {
        $token = 'old-pass-token-abcdefghijklmnopqrstuvwxyz012345';
        AccessPass::factory()->withPlainToken($token)->expired()->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token)
            ->get(route('lobby'))
            ->assertRedirect(route('checkout.show'));
    }
}
