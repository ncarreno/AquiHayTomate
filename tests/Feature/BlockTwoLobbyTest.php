<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use App\Models\Game;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BlockTwoLobbyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lobby_unlocks_the_second_block_of_games_after_consent(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'block-two-lobby-token-abcdefghijklmnopqrst';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass);

        $this->get(route('lobby'))
            ->assertOk()
            ->assertSee(route('games.blindfold'), false)
            ->assertSee(route('games.body-map'), false)
            ->assertSee(route('games.find-the-spot'), false)
            ->assertSee(route('games.no-hands'), false)
            ->assertSee(route('games.guided-massage'), false)
            ->assertSee(route('games.fantasy-box'), false)
            ->assertSee(route('games.yes-list'), false)
            ->assertSee(route('games.home-date'), false)
            ->assertSee('Cambio de roles')
            ->assertSee('Sala con código')
            ->assertSee('No disponible');

        $this->assertTrue(Game::query()->where('slug', 'ojos-vendados')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'mapa-del-cuerpo')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'encuentra-el-punto')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'sin-manos')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'masaje-guiado')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'caja-de-fantasias')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'lista-de-sies')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'cita-en-casa')->where('is_available', true)->exists());
        $this->assertTrue(Game::query()->where('slug', 'cambio-de-roles')->where('is_available', false)->exists());
        $this->assertTrue(Game::query()->where('slug', 'ordenes-suaves')->where('is_available', false)->exists());
        $this->assertTrue(Game::query()->where('slug', 'sala-con-codigo')->where('is_available', false)->exists());
        $this->assertTrue(Game::query()->where('slug', 'retos-secretos')->where('is_available', false)->exists());
    }
}
