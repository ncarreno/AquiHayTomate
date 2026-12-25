<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_legal_pages_are_public_and_written_in_spanish(): void
    {
        $this->get(route('legal.notice'))
            ->assertOk()
            ->assertSee('Aviso legal')
            ->assertSee('18 años')
            ->assertSee('condiciones del pase');

        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Privacidad')
            ->assertSee('RGPD')
            ->assertSee('No guardamos las cartas jugadas');

        $this->get(route('legal.cookies'))
            ->assertOk()
            ->assertSee('Cookies')
            ->assertSee('No usamos cookies de publicidad');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Condiciones del pase')
            ->assertSee('2,00 €')
            ->assertSee('24 horas')
            ->assertSee('no Stripe');
    }

    public function test_home_and_checkout_link_to_the_legal_pages(): void
    {
        $this->confirmAge()
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('legal.notice'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.cookies'), false)
            ->assertSee(route('legal.terms'), false);

        $this->confirmAge()
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee(route('legal.terms'), false);
    }
}
