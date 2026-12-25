<?php

namespace Tests;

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
}
