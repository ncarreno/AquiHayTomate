<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use App\Models\Game;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BlockThreeLobbyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lobby_unlocks_the_third_block_of_games_after_consent(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'block-three-lobby-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass);

        $this->get(route('lobby'))
            ->assertOk()
            ->assertSee(route('games.role-swap'), false)
            ->assertSee(route('games.soft-orders'), false)
            ->assertSee(route('games.short-scenes'), false)
            ->assertSee(route('games.paired-reading'), false)
            ->assertSee('Cambio de roles')
            ->assertSee('Órdenes suaves')
            ->assertSee('Escenas cortas')
            ->assertSee('Lectura a dos')
            ->assertSee('Sala con código')
            ->assertSee(route('rooms.lobby'), false)
            ->assertSee('Preguntas que acercan')
            ->assertSee('No disponible');

        $this->assertTrue(Game::query()->where('slug', 'cambio-de-roles')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'ordenes-suaves')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'escenas-cortas')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'lectura-a-dos')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'sala-con-codigo')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'retos-secretos')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'preguntas-que-acercan')->where('is_available', false)->exists());
    }
}
