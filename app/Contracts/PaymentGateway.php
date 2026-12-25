<?php

namespace App\Contracts;

use App\Models\PendingCheckout;
use App\Payments\PaymentResult;

interface PaymentGateway
{
    public function driver(): string;

    public function chargesImmediately(): bool;

    public function isReady(): bool;

    public function charge(int $amountCents, string $currency, ?string $email = null): PaymentResult;

    public function checkoutRedirectUrl(PendingCheckout $checkout): string;
}
