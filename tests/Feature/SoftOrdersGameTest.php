<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\SoftOrdersGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SoftOrdersGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_soft_orders_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.soft-orders'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_safeword_stays_visible_and_stop_ends_the_round(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedSoftOrders();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->assertSee('tomate')
            ->assertSee('Parar ahora')
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('tomate')
            ->call('chooseLeader', 1)
            ->assertSee('Orden suave permitida.')
            ->assertSee('tomate')
            ->assertSee('Parar ahora')
            ->call('stopNow')
            ->assertSet('finished', true)
            ->assertSee('Habéis parado las órdenes suaves');
    }

    public function test_skipping_an_order_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedSoftOrders();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseLeader', 1)
            ->assertSet('currentTurn', 1)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2);
    }

    public function test_completing_the_last_order_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedSoftOrders();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseLeader', 1)
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron las órdenes');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'softorders-intensity-token-abcdefghijklmn';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedSoftOrders();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseLeader', 1)
            ->assertSee('Orden suave permitida.')
            ->assertDontSee('Orden intensa bloqueada.');
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'softorders-limits-token-abcdefghijklmnopq';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedSoftOrders();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['ordenes', 'venda'])->create([
            'body' => 'Orden con venda que no debe salir.',
            'sort_order' => 2,
        ]);

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['venda'] = LimitChoice::No->value;

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseLeader', 1)
            ->assertSee('Orden suave permitida.')
            ->assertDontSee('Orden con venda que no debe salir.');
    }

    public function test_rejected_orders_limit_blocks_the_game(): void
    {
        $token = 'softorders-ordenes-limit-token-abcdefghij';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedSoftOrders();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['ordenes'] = LimitChoice::No->value;

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Este juego pide el límite de órdenes')
            ->assertSee('tomate')
            ->call('chooseLeader', 1)
            ->assertDontSee('Orden suave permitida.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedSoftOrders();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SoftOrdersGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseLeader', 1)
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 2);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'softorders-game-token-abcdefghijklmnopqrs';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
            'safeword' => 'tomate',
        ]);

        return [$token, $pass];
    }

    private function seedSoftOrders(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'ordenes-suaves',
            'name' => 'Órdenes suaves',
            'route_name' => 'games.soft-orders',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'ordenes',
            'name' => 'Órdenes',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['ordenes'])->create([
            'body' => 'Orden suave permitida.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->tagged(['ordenes'])->create([
            'body' => 'Orden intensa bloqueada.',
        ]);

        return $deck;
    }
}
