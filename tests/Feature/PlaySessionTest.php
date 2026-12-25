<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Livewire\CardGame;
use App\Livewire\SessionControls;
use App\Models\AccessPass;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlaySessionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pause_hides_the_current_card_and_keeps_the_safeword_visible(): void
    {
        $token = 'pause-pass-token-abcdefghijklmnopqrstuvwxyz123';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $prompt = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta visible solo mientras no hay pausa.',
        ]);

        $this->confirmAge();
        $this->startPlaySession($pass, ['safeword' => 'naranja']);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Suave->value)
            ->assertSee($prompt->body);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SessionControls::class)
            ->assertSee('naranja')
            ->call('pause')
            ->assertSee('Pausa')
            ->assertSee('naranja')
            ->assertSee('La partida está en pausa');

        $this->assertTrue(session(config('game.play_session_key'))['paused']);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->assertDontSee($prompt->body)
            ->assertSee('La partida está en pausa.');
    }

    public function test_discrete_mode_replaces_the_game_with_a_neutral_screen(): void
    {
        $token = 'hide-pass-token-abcdefghijklmnopqrstuvwxyz1234';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta que no debe verse en modo discreto.',
        ]);

        $this->confirmAge();
        $this->startPlaySession($pass, ['safeword' => 'limon']);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SessionControls::class)
            ->call('hide')
            ->assertSee('Lista de la compra')
            ->assertSee('Notas')
            ->assertDontSee('limon')
            ->assertDontSee('Palabra de seguridad');

        $this->assertTrue(session(config('game.play_session_key'))['discrete']);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->assertDontSee('Carta que no debe verse en modo discreto.')
            ->assertDontSee('Palabra de seguridad');
    }

    public function test_discrete_mode_page_html_omits_game_header_titles_and_card_text(): void
    {
        $token = 'discrete-html-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $prompt = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Texto de carta que no debe quedar en el HTML discreto.',
        ]);

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, [
            'safeword' => 'limon',
            'discrete' => true,
        ]);

        $this->get(route('games.cards'))
            ->assertOk()
            ->assertSee('Lista de la compra')
            ->assertSee('Notas')
            ->assertDontSee(config('app.name'))
            ->assertDontSee('+18')
            ->assertDontSee('Cartas de Tomate')
            ->assertDontSee('Palabra de seguridad')
            ->assertDontSee('limon')
            ->assertDontSee($prompt->body)
            ->assertDontSee('Elegid un mazo')
            ->assertDontSee('Elegid la intensidad');
    }

    public function test_expired_pass_cannot_continue_the_game(): void
    {
        $token = 'play-expired-token-abcdefghijklmnopqrstuvwxyz';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass);

        $pass->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->get(route('games.cards'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_card_game_hides_intensities_above_the_session_maximum(): void
    {
        $token = 'max-intensity-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Carta suave permitida.',
        ]);
        Prompt::factory()->intensity(CardIntensity::Intenso)->create([
            'body' => 'Carta intensa bloqueada.',
        ]);

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->assertSee('Suave')
            ->assertDontSee('Intenso')
            ->call('start', CardIntensity::Intenso->value)
            ->assertDontSee('Carta intensa bloqueada.')
            ->assertSet('intensity', null);
    }
}
