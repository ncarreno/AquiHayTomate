<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Livewire\DesireRouletteGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\Prompt;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class BlockOneLobbyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lobby_unlocks_the_first_block_of_games_after_consent(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'block-one-lobby-token-abcdefghijklmnopqrst';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass);

        $this->get(route('lobby'))
            ->assertOk()
            ->assertSee(route('games.cards'), false)
            ->assertSee(route('games.truth-or-dare'), false)
            ->assertSee(route('games.never-have-i-ever'), false)
            ->assertSee(route('games.dice'), false)
            ->assertSee(route('games.roulette'), false)
            ->assertSee(route('games.countdown'), false)
            ->assertSee(route('games.traffic-light'), false)
            ->assertSee('Elige tu carta')
            ->assertSee('Ojos vendados')
            ->assertSee('No disponible');

        $this->assertTrue(Game::query()->where('slug', 'ojos-vendados')->where('is_available', false)->exists());
        $this->assertTrue(Game::query()->where('slug', 'cita-en-casa')->where('is_available', false)->exists());
        $this->assertTrue(Game::query()->where('slug', 'sala-con-codigo')->where('is_available', false)->exists());
    }

    public function test_closing_the_session_after_roulette_leaves_no_played_prompts_or_sectors(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'block-one-privacy-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(DesireRouletteGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->set('newSector', 'Fantasía que no debe persistir')
            ->call('addSector')
            ->call('confirmSectors')
            ->call('spin');

        $promptCount = Prompt::query()->count();

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertFalse(Schema::hasTable('fantasies'));
        $this->assertFalse(Schema::hasTable('roulette_sectors'));
        $this->assertDatabaseCount('prompts', $promptCount);
        $this->assertDatabaseMissing('prompts', [
            'body' => 'Fantasía que no debe persistir',
        ]);
    }
}
