<?php

namespace App\Support;

use App\Models\AccessPass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class PassCookie
{
    public function name(): string
    {
        return (string) config('game.cookie_name');
    }

    public function queue(string $plainToken, AccessPass $pass): void
    {
        $minutes = max(1, (int) now()->diffInMinutes($pass->expires_at, false));

        Cookie::queue(cookie(
            name: $this->name(),
            value: $plainToken,
            minutes: $minutes,
            httpOnly: true,
            sameSite: 'lax',
        ));
    }

    public function forget(): void
    {
        Cookie::queue(Cookie::forget($this->name()));
    }

    public function current(Request $request): ?AccessPass
    {
        $plainToken = $request->cookie($this->name());

        if (! is_string($plainToken) || $plainToken === '') {
            return null;
        }

        $pass = AccessPass::query()
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if ($pass === null || ! $pass->isActive()) {
            return null;
        }

        return $pass;
    }
}
