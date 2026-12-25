<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_redirects_guests_to_the_age_gate(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('age-gate.show'));
    }
}
