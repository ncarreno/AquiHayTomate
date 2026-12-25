<?php

namespace Tests\Feature;

use App\Enums\CardIntensity;
use App\Livewire\CardGame;
use App\Logging\RedactSensitiveLogData;
use App\Models\AccessPass;
use App\Models\Prompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

class PrivacyLogTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_logs_do_not_store_pass_tokens(): void
    {
        $token = 'privacy-pass-token-abcdefghijklmnopqrstuvwxyz12';
        AccessPass::factory()->withPlainToken($token)->create();
        $logPath = $this->useTemporaryLogFile();

        $this->confirmAge()
            ->get(route('passes.resume', ['token' => $token]))
            ->assertRedirect(route('lobby'));

        logger()->error('Fallo al reanudar '.route('passes.resume', ['token' => $token]), [
            'token' => $token,
            'access_pass' => $token,
        ]);

        $contents = (string) file_get_contents($logPath);

        $this->assertStringNotContainsString($token, $contents);
        $this->assertStringContainsString('[redacted]', $contents);
    }

    public function test_playing_a_card_does_not_write_the_prompt_body_to_logs(): void
    {
        $token = 'privacy-card-token-abcdefghijklmnopqrstuvwxy';
        $pass = AccessPass::factory()->withPlainToken($token)->create();
        $prompt = Prompt::factory()->intensity(CardIntensity::Suave)->create([
            'body' => 'Texto íntimo que no debe quedar en el log.',
        ]);
        $logPath = $this->useTemporaryLogFile();

        $this->confirmAge();
        $this->startPlaySession($pass, [
            'max_intensity' => CardIntensity::Suave->value,
            'consented_at' => now()->toIso8601String(),
            'safeword' => 'tomate',
            'mode' => 'shared',
        ]);

        Livewire::withCookies([config('game.cookie_name') => $token])
            ->test(CardGame::class)
            ->call('chooseDeck', 'clasico')
            ->call('start', CardIntensity::Suave->value)
            ->assertSee($prompt->body);

        logger()->error('Fallo durante la partida', [
            'body' => $prompt->body,
        ]);

        $contents = file_exists($logPath) ? (string) file_get_contents($logPath) : '';

        $this->assertStringNotContainsString($prompt->body, $contents);
        $this->assertStringNotContainsString($token, $contents);
    }

    private function useTemporaryLogFile(): string
    {
        $logPath = storage_path('logs/privacy-test.log');

        if (file_exists($logPath)) {
            unlink($logPath);
        }

        config([
            'logging.default' => 'single',
            'logging.channels.single.path' => $logPath,
            'logging.channels.single.tap' => [RedactSensitiveLogData::class],
        ]);

        Log::forgetChannel('single');
        $this->app->forgetInstance('log');

        return $logPath;
    }
}
