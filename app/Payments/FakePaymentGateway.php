<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use App\Models\PendingCheckout;
use Illuminate\Support\Str;
use RuntimeException;

class FakePaymentGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'fake';
    }

    public function chargesImmediately(): bool
    {
        return true;
    }

    public function isReady(): bool
    {
        return ! app()->isProduction();
    }

    public function charge(int $amountCents, string $currency, ?string $email = null): PaymentResult
    {
        if (app()->isProduction()) {
            return PaymentResult::failure('El cobro de prueba no está disponible en producción.');
        }

        return PaymentResult::success('fake_'.Str::lower(Str::random(16)));
    }

    public function checkoutRedirectUrl(PendingCheckout $checkout): string
    {
        throw new RuntimeException('El cobro de prueba no redirige a un procesador.');
    }
}
