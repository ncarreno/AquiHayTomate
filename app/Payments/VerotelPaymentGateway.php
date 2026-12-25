<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use App\Models\PendingCheckout;
use RuntimeException;

class VerotelPaymentGateway implements PaymentGateway
{
    public function __construct(private VerotelFlexPay $flexPay) {}

    public function driver(): string
    {
        return 'verotel';
    }

    public function chargesImmediately(): bool
    {
        return false;
    }

    public function isReady(): bool
    {
        return $this->flexPay->isConfigured();
    }

    public function charge(int $amountCents, string $currency, ?string $email = null): PaymentResult
    {
        return PaymentResult::failure('El cobro con Verotel se completa en la página del procesador.');
    }

    public function checkoutRedirectUrl(PendingCheckout $checkout): string
    {
        if (! $this->isReady()) {
            throw new RuntimeException('Faltan las credenciales de Verotel.');
        }

        $amount = number_format($checkout->amount_cents / 100, 2, '.', '');

        $parameters = [
            'priceAmount' => $amount,
            'priceCurrency' => $checkout->currency,
            'description' => 'Pase de '.(int) config('game.pass_hours').' horas de '.config('app.name'),
            'referenceID' => $checkout->reference,
            'successURL' => route('checkout.success', ['reference' => $checkout->reference]),
            'declineURL' => route('checkout.decline', ['reference' => $checkout->reference]),
        ];

        if (is_string($checkout->email) && $checkout->email !== '') {
            $parameters['email'] = $checkout->email;
        }

        return $this->flexPay->purchaseUrl($parameters);
    }

    public function flexPay(): VerotelFlexPay
    {
        return $this->flexPay;
    }
}
