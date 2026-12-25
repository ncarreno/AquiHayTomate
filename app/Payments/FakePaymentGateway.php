<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Support\Str;

class FakePaymentGateway implements PaymentGateway
{
    public function charge(int $amountCents, string $currency, ?string $email = null): PaymentResult
    {
        if (app()->isProduction()) {
            return PaymentResult::failure('El cobro de prueba no está disponible en producción.');
        }

        return PaymentResult::success('fake_'.Str::lower(Str::random(16)));
    }
}
