<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\RoleSwapGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RoleSwapGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_role_swap_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.role-swap'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_proposal_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedRoleSwap();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoleSwapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
            ->assertSee('Propuesta suave permitida.')
            ->assertSet('currentTurn', 2)
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 1);
    }

    public function test_completing_the_last_proposal_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedRoleSwap();
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoleSwapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron las propuestas');
    }

    public function test_finishing_early_does_not_claim_the_deck_is_empty(): void
    {
        [$token] = $this->actingReadyToPlay();
        $deck = $this->seedRoleSwap();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['roles'])->create([
            'body' => 'Segunda propuesta suave.',
            'sort_order' => 2,
        ]);
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoleSwapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
            ->call('finish')
            ->assertSet('finished', true)
            ->assertSet('deckExhausted', false)
            ->assertSee('Habéis cerrado el cambio de roles')
            ->assertDontSee('Se acabaron las propuestas');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'roleswap-intensity-token-abcdefghijklmnop';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedRoleSwap();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoleSwapGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
            ->assertSee('Propuesta suave permitida.')
            ->assertDontSee('Propuesta intensa bloqueada.');
    }

    public function test_prompts_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'roleswap-limits-token-abcdefghijklmnopqrs';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedRoleSwap();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['roles', 'venda'])->create([
            'body' => 'Propuesta con venda que no debe salir.',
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
            ->test(RoleSwapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
            ->assertSee('Propuesta suave permitida.')
            ->assertDontSee('Propuesta con venda que no debe salir.');
    }

    public function test_rejected_roles_limit_blocks_the_game(): void
    {
        $token = 'roleswap-roles-limit-token-abcdefghijklmn';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedRoleSwap();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['roles'] = LimitChoice::No->value;

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoleSwapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Este juego pide el límite de roles')
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
            ->assertDontSee('Propuesta suave permitida.');
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedRoleSwap();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(RoleSwapGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('chooseUsualLeader', 1)
            ->call('acceptSwap')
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
        $token = 'roleswap-game-token-abcdefghijklmnopqrstu';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedRoleSwap(): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'cambio-de-roles',
            'name' => 'Cambio de roles',
            'route_name' => 'games.role-swap',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'propuestas',
            'name' => 'Propuestas',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['roles'])->create([
            'body' => 'Propuesta suave permitida.',
        ]);
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->tagged(['roles'])->create([
            'body' => 'Propuesta intensa bloqueada.',
        ]);

        return $deck;
    }
}
