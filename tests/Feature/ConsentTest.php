<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Enums\PlayMode;
use App\Livewire\SessionConsent;
use App\Models\AccessPass;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ConsentTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_consent_page_requires_an_active_pass(): void
    {
        $this->confirmAge()
            ->get(route('session.consent'))
            ->assertRedirect(route('checkout.show'));
    }

    public function test_card_game_redirects_to_consent_when_the_session_is_not_prepared(): void
    {
        $token = 'consent-pass-token-abcdefghijklmnopqrstuvwxyz01';
        AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token)
            ->get(route('games.cards'))
            ->assertRedirect(route('session.consent'));
    }

    public function test_saving_consent_stores_limits_in_the_session_and_opens_the_lobby(): void
    {
        $token = 'consent-save-token-abcdefghijklmnopqrstuvwxyz02';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }
        $limits['venda'] = LimitChoice::No->value;
        $limits['roles'] = LimitChoice::Maybe->value;

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SessionConsent::class)
            ->set('partnerOne', 'Luna')
            ->set('partnerTwo', 'Sol')
            ->set('limits', $limits)
            ->set('maxIntensity', CardIntensity::Medio->value)
            ->set('safeword', 'piña')
            ->set('mode', PlayMode::Shared->value)
            ->set('adultsConsent', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('lobby'));

        $session = session(config('game.play_session_key'));

        $this->assertIsArray($session);
        $this->assertSame($pass->id, $session['pass_id']);
        $this->assertSame('Luna', $session['partner_one']);
        $this->assertSame('piña', $session['safeword']);
        $this->assertSame(CardIntensity::Medio->value, $session['max_intensity']);
        $this->assertSame(LimitChoice::No->value, $session['limits']['venda']);
        $this->assertFalse(Schema::hasTable('play_sessions'));
        $this->assertFalse(Schema::hasTable('played_cards'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
    }

    public function test_two_devices_consent_opens_the_room_lobby(): void
    {
        $token = 'consent-two-devices-token-abcdefghijklmnopq';
        AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge();

        $limits = [];
        foreach (array_keys(config('game.limits')) as $key) {
            $limits[$key] = LimitChoice::Yes->value;
        }

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SessionConsent::class)
            ->set('limits', $limits)
            ->set('maxIntensity', CardIntensity::Suave->value)
            ->set('safeword', 'mango')
            ->set('mode', PlayMode::TwoDevices->value)
            ->set('adultsConsent', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('rooms.lobby'));
    }

    public function test_consent_requires_a_safeword_and_adult_agreement(): void
    {
        $token = 'consent-invalid-token-abcdefghijklmnopqrstuvw03';
        AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge();

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(SessionConsent::class)
            ->set('safeword', '')
            ->set('adultsConsent', false)
            ->call('save')
            ->assertHasErrors([
                'safeword' => 'Elegid una palabra de seguridad.',
                'adultsConsent' => 'Confirmad que sois adultos y que jugáis porque ambos queréis.',
            ]);

        $this->assertNull(session(config('game.play_session_key')));
    }

    public function test_closing_the_session_clears_consent_without_storing_play_details(): void
    {
        $token = 'consent-close-token-abcdefghijklmnopqrstuvw04';
        $pass = AccessPass::factory()->withPlainToken($token)->create();

        $this->confirmAge()
            ->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, ['safeword' => 'mango']);

        $this->post(route('session.destroy'))
            ->assertRedirect(route('lobby'));

        $this->assertNull(session(config('game.play_session_key')));
        $this->assertFalse(Schema::hasTable('fantasies'));
        $this->assertFalse(Schema::hasTable('played_prompts'));
        $this->assertFalse(Schema::hasTable('cards'));
        $this->assertDatabaseCount('prompts', 0);
    }
}
