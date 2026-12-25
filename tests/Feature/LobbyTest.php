<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LobbyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lobby_shows_remaining_time_and_the_resume_link_while_the_pass_is_active(): void
    {
        $this->travelTo('2026-12-25 20:00:00');

        $token = 'lobby-resume-token-abcdefghijklmnopqrstuvwxyz1';
        AccessPass::factory()->withPlainToken($token)->create([
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token)
            ->get(route('lobby'))
            ->assertOk()
            ->assertSee('Os quedan 24 h 0 min')
            ->assertSee(route('passes.resume', ['token' => $token]), false)
            ->assertSee('Preparar la sesión')
            ->assertSee('Cartas')
            ->assertSee('Azar')
            ->assertSee('Tiempo')
            ->assertSee('Sentidos')
            ->assertSee('Roles')
            ->assertSee('Conexión')
            ->assertSee('A distancia')
            ->assertSee('No disponible');
    }

    public function test_lobby_unlocks_available_games_after_consent(): void
    {
        $token = 'lobby-ready-token-abcdefghijklmnopqrstuvwxyz12';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, [
            'safeword' => 'melon',
            'mode' => 'two_devices',
        ]);

        $this->get(route('lobby'))
            ->assertOk()
            ->assertSee('melon')
            ->assertSee('Cartas de Tomate')
            ->assertSee(route('games.cards'), false)
            ->assertSee(route('rooms.lobby'), false)
            ->assertSee('Cread una sala o uníos con el código');
    }

    public function test_expired_pass_cannot_open_the_lobby(): void
    {
        $token = 'lobby-expired-token-abcdefghijklmnopqrstuvwxy';
        AccessPass::factory()->withPlainToken($token)->expired()->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token)
            ->get(route('lobby'))
            ->assertRedirect(route('checkout.show'));
    }
}
