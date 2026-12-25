<?php

namespace App\Support;

class SensitiveLogRedactor
{
    /**
     * @param  array<array-key, mixed>  $context
     * @return array<array-key, mixed>
     */
    public function redactContext(array $context): array
    {
        $redacted = [];

        foreach ($context as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $redacted[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $redacted[$key] = $this->redactContext($value);

                continue;
            }

            $redacted[$key] = is_string($value) ? $this->redact($value) : $value;
        }

        return $redacted;
    }

    public function redact(string $value): string
    {
        $value = preg_replace('#(/pase/)[A-Za-z0-9]+#', '$1[redacted]', $value) ?? $value;
        $value = preg_replace('/\b('.preg_quote((string) config('game.cookie_name'), '/').'=)[^;\s]+/i', '$1[redacted]', $value) ?? $value;
        $value = preg_replace('/\b(token|resume_token|access_pass|signature|signatureKey)=([^&\s]+)/i', '$1=[redacted]', $value) ?? $value;

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        return in_array(strtolower($key), [
            'token',
            'plain_token',
            'resume_token',
            'access_pass',
            'password',
            'signature',
            'signaturekey',
            'signature_key',
            'body',
            'prompt',
            'card',
            'fantasy',
            'message',
        ], true);
    }
}
