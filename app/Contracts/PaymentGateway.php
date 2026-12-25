<?php

namespace App\Contracts;

use App\Payments\PaymentResult;

interface PaymentGateway
{
    public function charge(int $amountCents, string $currency, ?string $email = null): PaymentResult;
}
