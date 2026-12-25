<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SearchIndexingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_robots_txt_disallows_game_and_payment_paths(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Disallow: /jugar', false);
        $response->assertSee('Disallow: /pago', false);
        $response->assertSee('Disallow: /pase', false);
        $response->assertSee('Disallow: /interno', false);
    }

    public function test_game_lobby_sends_noindex_headers_and_meta(): void
    {
        $token = 'noindex-pass-token-abcdefghijklmnopqrstuvwxyz';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token)
            ->get(route('lobby'))
            ->assertOk()
            ->assertSee('noindex,nofollow', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->assertTrue($pass->isActive());
    }

    public function test_card_game_page_is_not_indexable(): void
    {
        $token = 'noindex-cards-token-abcdefghijklmnopqrstuvw';
        AccessPass::factory()->withPlainToken($token)->create();

        $pass = AccessPass::query()->firstOrFail();

        $this->confirmAge();
        $this->startPlaySession($pass);

        $this->withCookie(config('game.cookie_name'), $token)
            ->get(route('games.cards'))
            ->assertOk()
            ->assertSee('noindex,nofollow,noarchive', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
