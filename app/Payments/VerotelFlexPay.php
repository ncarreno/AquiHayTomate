<?php

namespace App\Payments;

class VerotelFlexPay
{
    public function __construct(
        private string $shopId,
        private string $signatureKey,
        private string $baseUrl,
    ) {}

    public function isConfigured(): bool
    {
        return $this->shopId !== '' && $this->signatureKey !== '';
    }

    /**
     * @param  array<string, scalar|null>  $parameters
     */
    public function sign(array $parameters, bool $excludeEmail = true): string
    {
        unset($parameters['signature']);

        if ($excludeEmail) {
            unset($parameters['email'], $parameters['oneClickToken']);
        }

        $normalized = [];

        foreach ($parameters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $normalized[(string) $key] = (string) $value;
        }

        ksort($normalized);

        $parts = [$this->signatureKey];

        foreach ($normalized as $key => $value) {
            $parts[] = $key.'='.$value;
        }

        return hash('sha256', implode(':', $parts));
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function signatureIsValid(array $parameters): bool
    {
        $provided = $parameters['signature'] ?? null;

        if (! is_string($provided) || $provided === '') {
            return false;
        }

        $forSignature = [];

        foreach ($parameters as $key => $value) {
            if (! is_scalar($value) && $value !== null) {
                continue;
            }

            $forSignature[(string) $key] = $value === null ? null : (string) $value;
        }

        return hash_equals($this->sign($forSignature, excludeEmail: false), $provided);
    }

    /**
     * @param  array<string, scalar|null>  $parameters
     */
    public function purchaseUrl(array $parameters): string
    {
        $payload = array_merge([
            'version' => '4',
            'shopID' => $this->shopId,
            'type' => 'purchase',
        ], $parameters);

        $payload['signature'] = $this->sign($payload);

        $query = [];

        foreach ($payload as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query[$key] = (string) $value;
        }

        return rtrim($this->baseUrl, '/').'/startorder?'.http_build_query($query);
    }

    public function shopId(): string
    {
        return $this->shopId;
    }
}
