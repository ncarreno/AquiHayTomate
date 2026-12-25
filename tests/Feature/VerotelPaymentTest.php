<?php

namespace Tests\Feature;

use App\Models\AccessPass;
use App\Models\PendingCheckout;
use App\Payments\VerotelFlexPay;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class VerotelPaymentTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_verotel_checkout_redirects_to_flexpay_when_credentials_exist(): void
    {
        $this->configureVerotel();

        $response = $this->confirmAge()
            ->post(route('checkout.store'), [
                'email' => 'pareja@example.com',
                'accept_terms' => '1',
            ]);

        $checkout = PendingCheckout::query()->first();

        $this->assertNotNull($checkout);
        $response->assertRedirect();
        $this->assertStringStartsWith('https://secure.verotel.com/startorder?', $response->headers->get('Location'));
        $this->assertSame(0, AccessPass::query()->count());
        $this->assertSame(PendingCheckout::STATUS_PENDING, $checkout->status);
    }

    public function test_verotel_checkout_fails_without_credentials(): void
    {
        config([
            'payments.driver' => 'verotel',
            'payments.verotel.shop_id' => '',
            'payments.verotel.signature_key' => '',
        ]);

        $this->confirmAge()
            ->from(route('checkout.show'))
            ->post(route('checkout.store'), [
                'accept_terms' => '1',
            ])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors([
                'payment' => 'El cobro real aún no está configurado.',
            ]);

        $this->assertSame(0, AccessPass::query()->count());
        $this->assertSame(0, PendingCheckout::query()->count());
    }

    public function test_valid_postback_activates_the_pass_without_creating_a_second_one(): void
    {
        $this->configureVerotel();
        $checkout = PendingCheckout::factory()->create([
            'email' => 'pareja@example.com',
        ]);

        $query = $this->signedPostback($checkout, '998877');

        $this->get(route('payments.verotel.postback', $query))
            ->assertOk()
            ->assertSee('OK');

        $this->get(route('payments.verotel.postback', $query))
            ->assertOk()
            ->assertSee('OK');

        $this->assertSame(1, AccessPass::query()->count());
        $this->assertTrue($checkout->fresh()->isPaid());
        $this->assertSame('pareja@example.com', AccessPass::query()->first()->email);
    }

    public function test_invalid_postback_signature_is_rejected(): void
    {
        $this->configureVerotel();
        $checkout = PendingCheckout::factory()->create();

        $this->get(route('payments.verotel.postback', [
            'shopID' => '12345',
            'type' => 'purchase',
            'referenceID' => $checkout->reference,
            'saleID' => '1',
            'priceAmount' => '2.00',
            'priceCurrency' => 'EUR',
            'signature' => 'firma-invalida',
        ]))
            ->assertStatus(400)
            ->assertSee('ERROR');

        $this->assertSame(0, AccessPass::query()->count());
    }

    public function test_success_return_sets_the_pass_cookie_after_postback(): void
    {
        $this->configureVerotel();
        $checkout = PendingCheckout::factory()->create();

        $this->get(route('payments.verotel.postback', $this->signedPostback($checkout, '112233')))
            ->assertOk();

        $this->confirmAge()
            ->get(route('checkout.success', ['reference' => $checkout->reference]))
            ->assertRedirect(route('lobby'))
            ->assertCookie(config('game.cookie_name'));
    }

    private function configureVerotel(): void
    {
        config([
            'payments.driver' => 'verotel',
            'payments.verotel.shop_id' => '12345',
            'payments.verotel.signature_key' => 'test-signature-key',
            'payments.verotel.base_url' => 'https://secure.verotel.com',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function signedPostback(PendingCheckout $checkout, string $saleId): array
    {
        $flexPay = new VerotelFlexPay('12345', 'test-signature-key', 'https://secure.verotel.com');

        $payload = [
            'shopID' => '12345',
            'type' => 'purchase',
            'referenceID' => $checkout->reference,
            'saleID' => $saleId,
            'priceAmount' => '2.00',
            'priceCurrency' => 'EUR',
        ];

        $payload['signature'] = $flexPay->sign($payload, excludeEmail: false);

        return $payload;
    }
}
