<?php

namespace App\Actions;

use App\Models\AccessPass;
use Illuminate\Support\Str;

class ActivateAccessPass
{
    /**
     * @return array{pass: AccessPass, token: string}
     */
    public function handle(?string $email = null): array
    {
        $token = Str::random(64);
        $paidAt = now();

        $pass = AccessPass::query()->create([
            'token_hash' => hash('sha256', $token),
            'email' => $email,
            'amount_cents' => (int) config('game.pass_price_cents'),
            'currency' => (string) config('game.pass_currency'),
            'paid_at' => $paidAt,
            'expires_at' => $paidAt->copy()->addHours((int) config('game.pass_hours')),
        ]);

        return [
            'pass' => $pass,
            'token' => $token,
        ];
    }
}
