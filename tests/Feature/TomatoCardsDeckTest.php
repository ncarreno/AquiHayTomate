<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Livewire\CardGame;
use App\Models\AccessPass;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Support\DeckEngine;
use App\Support\PlaySession;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TomatoCardsDeckTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_classic_deck_has_at_least_forty_cards_per_intensity(): void
    {
        $this->seed(GameCatalogSeeder::class);

        $deck = $this->tomatoDeck('clasico');

        foreach (CardIntensity::cases() as $intensity) {
            $count = Prompt::query()
                ->whereBelongsTo($deck, 'deck')
                ->where('intensity', $intensity)
                ->where('is_active', true)
                ->count();

            $this->assertGreaterThanOrEqual(40, $count, $intensity->value);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function thematicDecks(): array
    {
        return [
            'previos' => ['previos'],
            'masaje' => ['masaje'],
            'deseo' => ['deseo'],
            'cierre' => ['cierre'],
        ];
    }

    #[DataProvider('thematicDecks')]
    public function test_thematic_deck_is_seeded_with_cards_in_every_intensity(string $slug): void
    {
        $this->seed(GameCatalogSeeder::class);

        $deck = $this->tomatoDeck($slug);

        $this->assertTrue($deck->is_active);
        $this->assertNotSame('', $deck->name);

        foreach (CardIntensity::cases() as $intensity) {
            $this->assertGreaterThan(
                0,
                Prompt::query()
                    ->whereBelongsTo($deck, 'deck')
                    ->where('intensity', $intensity)
                    ->where('is_active', true)
                    ->count(),
                $slug.' '.$intensity->value,
            );
        }
    }

    public function test_seeded_limit_tags_match_the_existing_consent_limits(): void
    {
        $this->seed(GameCatalogSeeder::class);

        $allowed = array_keys(config('game.limits'));

        Prompt::query()->each(function (Prompt $prompt) use ($allowed): void {
            foreach ($prompt->limit_tags ?? [] as $tag) {
                $this->assertContains($tag, $allowed);
            }
        });
    }

    public function test_card_game_lists_classic_and_thematic_decks(): void
    {
        $this->seed(GameCatalogSeeder::class);
        [$token] = $this->actingReadyToPlay();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->assertSee('Elegid un mazo')
            ->assertSee('Clásico')
            ->assertSee('Previos')
            ->assertSee('Masaje')
            ->assertSee('Deseo')
            ->assertSee('Cierre');
    }

    public function test_starting_without_a_deck_does_not_draw_a_card(): void
    {
        $this->seed(GameCatalogSeeder::class);
        [$token] = $this->actingReadyToPlay();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('start', CardIntensity::Suave->value)
            ->assertSet('deckSlug', null)
            ->assertSet('intensity', null)
            ->assertSet('currentPromptId', null)
            ->assertSee('Elegid un mazo');
    }

    #[DataProvider('thematicDecks')]
    public function test_choosing_a_thematic_deck_draws_only_cards_from_that_deck(string $slug): void
    {
        $this->seed(GameCatalogSeeder::class);
        [$token] = $this->actingReadyToPlay();
        $deck = $this->tomatoDeck($slug);

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', $slug)
            ->assertSee($deck->name)
            ->call('start', CardIntensity::Suave->value);

        $promptId = $component->get('currentPromptId');
        $this->assertNotNull($promptId);

        $prompt = Prompt::query()->findOrFail($promptId);
        $this->assertSame($deck->id, $prompt->game_deck_id);
        $this->assertSame(CardIntensity::Suave, $prompt->intensity);

        $remainingIds = $component->get('remainingIds');
        $this->assertNotEmpty($remainingIds);

        $foreignCount = Prompt::query()
            ->whereIn('id', $remainingIds)
            ->where('game_deck_id', '!=', $deck->id)
            ->count();

        $this->assertSame(0, $foreignCount);
        $component->assertSee($prompt->body);
    }

    public function test_thematic_deck_respects_the_session_maximum_intensity(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'tomato-thematic-intensity-token-abcdefghijk';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'deseo')
            ->assertSee('Suave')
            ->assertDontSee('Medio')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertSet('intensity', null)
            ->assertSet('currentPromptId', null)
            ->call('start', CardIntensity::Suave->value)
            ->assertSet('intensity', CardIntensity::Suave->value)
            ->assertNotSet('currentPromptId', null);
    }

    public function test_rejected_limits_remove_matching_cards_from_a_thematic_deck(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'tomato-thematic-limits-token-abcdefghijklm';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['masaje'] = LimitChoice::No->value;

        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'masaje')
            ->call('start', CardIntensity::Suave->value)
            ->assertSet('finished', true)
            ->assertSet('currentPromptId', null)
            ->assertSee('Se acabaron las cartas');

        $blocked = Prompt::query()
            ->whereBelongsTo($this->tomatoDeck('masaje'), 'deck')
            ->where('intensity', CardIntensity::Suave)
            ->get()
            ->contains(fn (Prompt $candidate): bool => ! in_array('masaje', $candidate->limit_tags ?? [], true));

        $this->assertFalse($blocked);
    }

    public function test_maybe_limits_still_allow_thematic_cards(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'tomato-thematic-maybe-token-abcdefghijklmn';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Maybe->value;
        }

        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'limits' => $limits,
        ]);

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'masaje')
            ->call('start', CardIntensity::Suave->value)
            ->assertSet('deckSlug', 'masaje')
            ->assertNotSet('currentPromptId', null);
    }

    public function test_skip_and_soften_work_on_a_thematic_deck(): void
    {
        $this->seed(GameCatalogSeeder::class);
        [$token] = $this->actingReadyToPlay();

        $this->confirmAge();

        $component = Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'previos')
            ->call('start', CardIntensity::Medio->value)
            ->assertSee('Suavizar')
            ->call('skip')
            ->assertSet('skippedCount', 1);

        $component
            ->call('soften')
            ->assertDontSee('Suavizar');

        $prompt = Prompt::query()->findOrFail($component->get('currentPromptId'));
        $this->assertSame(CardIntensity::Suave, $prompt->intensity);
        $this->assertSame($this->tomatoDeck('previos')->id, $prompt->game_deck_id);
    }

    public function test_engine_filters_a_thematic_deck_by_intensity_and_limits(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $pass = AccessPass::factory()->create();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['venda'] = LimitChoice::No->value;

        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Medio->value,
            'limits' => $limits,
        ]);

        $game = Game::query()->where('slug', 'cartas-de-tomate')->firstOrFail();
        $deck = $this->tomatoDeck('previos');
        $engine = app(DeckEngine::class);
        $session = app(PlaySession::class);

        $medioIds = $engine->shuffledPromptIds($game, CardIntensity::Medio, $session, $deck);
        $intensoIds = $engine->shuffledPromptIds($game, CardIntensity::Intenso, $session, $deck);

        $this->assertNotEmpty($medioIds);
        $this->assertSame([], $intensoIds);

        $blocked = Prompt::query()
            ->whereIn('id', $medioIds)
            ->get()
            ->contains(fn (Prompt $prompt): bool => in_array('venda', $prompt->limit_tags ?? [], true));

        $this->assertFalse($blocked);
        $this->assertSame(
            count($medioIds),
            Prompt::query()->whereIn('id', $medioIds)->where('game_deck_id', $deck->id)->count(),
        );
    }

    public function test_closing_the_session_after_a_thematic_round_leaves_no_played_prompts(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $token = 'tomato-thematic-privacy-token-abcdefghijkl';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'cierre')
            ->call('start', CardIntensity::Suave->value)
            ->call('complete');

        $promptCount = Prompt::query()->count();

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('played_cards'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertFalse(Schema::hasTable('fantasies'));
        $this->assertDatabaseCount('prompts', $promptCount);
    }

    /**
     * @return array{0: string, 1: AccessPass}
     */
    private function actingReadyToPlay(): array
    {
        $token = 'tomato-decks-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Intenso->value,
        ]);

        return [$token, $pass];
    }

    private function tomatoDeck(string $slug): GameDeck
    {
        $game = Game::query()->where('slug', 'cartas-de-tomate')->firstOrFail();

        return GameDeck::query()
            ->whereBelongsTo($game)
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
