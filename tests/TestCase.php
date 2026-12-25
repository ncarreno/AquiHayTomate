<?php

namespace Tests;

use App\Models\AccessPass;
use App\Support\PlaySession;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function confirmAge(): static
    {
        $this->withSession([
            config('game.age_session_key') => true,
        ]);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function startPlaySession(AccessPass $pass, array $overrides = []): void
    {
        $payload = array_merge(app(PlaySession::class)->defaultPayload(), $overrides, [
            'pass_id' => $pass->id,
        ]);

        $this->withSession([
            config('game.play_session_key') => $payload,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function becomeDevice(string $token, AccessPass $pass, array $overrides = []): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->confirmAge();
        $this->withCookie(config('game.cookie_name'), $token);
        $this->startPlaySession($pass, $overrides);
    }
}
