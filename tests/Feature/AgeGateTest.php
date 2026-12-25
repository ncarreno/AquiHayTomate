<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AgeGateTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_redirects_to_age_gate_when_age_is_not_confirmed(): void
    {
        $this->get(route('home'))
            ->assertRedirect(route('age-gate.show'));
    }

    public function test_confirming_adulthood_opens_the_home_page(): void
    {
        $this->from(route('age-gate.show'))
            ->post(route('age-gate.store'), ['is_adult' => '1'])
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Aquí hay tomate.');
    }

    public function test_rejects_entry_when_adulthood_is_not_confirmed(): void
    {
        $this->from(route('age-gate.show'))
            ->post(route('age-gate.store'), [])
            ->assertRedirect(route('age-gate.show'))
            ->assertSessionHasErrors([
                'is_adult' => 'Debes confirmar que tienes 18 años o más.',
            ]);
    }

    public function test_leave_page_is_visible_without_confirming_age(): void
    {
        $this->get(route('age-gate.leave'))
            ->assertOk()
            ->assertSee('Esta web es solo para adultos');
    }
}
