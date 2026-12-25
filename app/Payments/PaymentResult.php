<?php

namespace App\Payments;

readonly class PaymentResult
{
    public function __construct(
        public bool $successful,
        public string $reference,
        public ?string $message = null,
    ) {}

    public static function success(string $reference): self
    {
        return new self(true, $reference);
    }

    public static function failure(string $message): self
    {
        return new self(false, '', $message);
    }
}
