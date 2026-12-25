<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\NeverHaveIEverGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NeverHaveIEverGameTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_never_have_i_ever_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('games.never-have-i-ever'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_skipping_a_statement_advances_the_deck(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedNeverHaveIEver();

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NeverHaveIEverGame::class)
            ->call('start', CardIntensity::Suave->value);

        $firstId = $component->get('currentPromptId');

        $component
            ->call('skip')
            ->assertSet('skippedCount', 1)
            ->assertNotSet('currentPromptId', $firstId);
    }

    public function test_completing_the_last_statement_finishes_the_game(): void
    {
        [$token] = $this->actingReadyToPlay();
        $this->seedNeverHaveIEver(statementCount: 1);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NeverHaveIEverGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->call('answerNever')
            ->assertSet('finished', true)
            ->assertSee('Se acabaron las frases');
    }

    public function test_intensity_above_the_session_maximum_is_not_offered_or_drawn(): void
    {
        $token = 'never-intensity-token-abcdefghijklmnopqrstuv';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->seedNeverHaveIEver();
        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(NeverHaveIEverGame::class)
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertDontSee('Yo nunca intenso bloqueado.');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertSame(CardIntensity::Suave, $prompt->intensity);
        $component->assertSee($prompt->body);
    }

    public function test_statements_tagged_with_a_rejected_limit_are_not_drawn(): void
    {
        $token = 'never-limits-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        [$statements] = $this->seedNeverHaveIEver(statementCount: 1);
        Prompt::factory()->forDeck($statements)->intensity(CardIntensity::Suave)->tagged(['venda'])->create([
            'body' => 'Yo nunca con venda que no debe salir.',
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
            ->test(NeverHaveIEverGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSee('Yo nunca suave permitido.')
            ->assertDontSee('Yo nunca con venda que no debe salir.')
            ->call('answerNever')
            ->assertSet('finished', true)
            ->assertDontSee('Yo nunca con venda que no debe salir.');
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'never-game-token-abcdefghijklmnopqrstuvwxyz';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    /**
     * @return array{0: GameDeck, 1: GameDeck}
     */
    private function seedNeverHaveIEver(int $statementCount = 2): array
    {
        $game = Game::factory()->available()->create([
            'slug' => 'yo-nunca',
            'name' => 'Yo nunca',
            'route_name' => 'games.never-have-i-ever',
        ]);
        $statements = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'afirmaciones',
            'name' => 'Afirmaciones',
        ]);
        $miniDares = GameDeck::factory()->create([
            'game_id' => $game->id,
            'slug' => 'mini-retos',
            'name' => 'Mini-retos',
        ]);

        Prompt::factory()->forDeck($statements)->intensity(CardIntensity::Suave)->create([
            'body' => 'Yo nunca suave permitido.',
            'sort_order' => 1,
        ]);

        if ($statementCount > 1) {
            Prompt::factory()->forDeck($statements)->intensity(CardIntensity::Suave)->create([
                'body' => 'Segunda frase suave de yo nunca.',
                'sort_order' => 2,
            ]);
        }

        Prompt::factory()->forDeck($statements)->intensity(CardIntensity::Intenso)->create([
            'body' => 'Yo nunca intenso bloqueado.',
        ]);
        Prompt::factory()->forDeck($miniDares)->intensity(CardIntensity::Suave)->create([
            'body' => 'Mini-reto suave de prueba.',
        ]);

        return [$statements, $miniDares];
    }
}
