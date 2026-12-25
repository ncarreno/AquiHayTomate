<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\GuidedMassageGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class GuidedMassageGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guided_massage_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.guided-massage'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_zone_advances_the_turn(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedMassage();
        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(GuidedMassageGame::class)
            ->call('start', CardIntensity::Suave->value);

        $firstId = $component->get('currentPromptId');
        $first = Prompt::query()->findOrFail($firstId);
        $this->assertContains($first->body, ['Zona suave uno.', 'Zona suave dos.']);

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertSet('currentTurn', 2)
            ->assertNotSet('currentPromptId', $firstId);
    }

    public function test_completing_the_last_zone_ends_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedMassage(zoneCount: 1);
        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(GuidedMassageGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('acceptZone')
            ->call('complete')
            ->assertSet('finished', true)
            ->assertSee('El masaje se ha cerrado');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'massage-intensity-token-abcdefghijklmnopqr';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedMassage();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(GuidedMassageGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertDontSee('Zona intensa bloqueada.');
    }

    public function test_zones_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'massage-limits-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $deck = $this->seedMassage();
        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Zona con venda bloqueada.',
            'sort_order' => 3,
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

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(GuidedMassageGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertDontSee('Zona con venda bloqueada.');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertNotContains('venda', $prompt->limit_tags ?? []);
    }

    public function test_closing_the_session_leaves_no_played_prompts(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedMassage();
        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(GuidedMassageGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('acceptZone')
            ->call('complete');

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertDatabaseCount('prompts', 3);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'massage-game-token-abcdefghijklmnopqrstuvw';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function seedMassage(int $zoneCount = 2): GameDeck
    {
        $game = Game::factory()->available()->create([
            'slug' => 'masaje-guiado',
            'name' => 'Masaje guiado',
            'route_name' => 'games.guided-massage',
        ]);
        $deck = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'zonas',
            'name' => 'Zonas',
        ]);

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
            'body' => 'Zona suave uno.',
            'sort_order' => 1,
        ]);

        if ($zoneCount > 1) {
            Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Suave)->tagged(['masaje'])->create([
                'body' => 'Zona suave dos.',
                'sort_order' => 2,
            ]);
        }

        Prompt::factory()->forDeck($deck)->intensity(CardIntensity::Intenso)->tagged(['masaje'])->create([
            'body' => 'Zona intensa bloqueada.',
        ]);

        return $deck;
    }
}
