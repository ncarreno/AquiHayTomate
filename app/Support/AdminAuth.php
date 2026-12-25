<?php

namespace App\Support;

class AdminAuth
{
    public function enabled(): bool
    {
        return filled(config('admin.password'));
    }

    public function check(): bool
    {
        return session(config('admin.session_key')) === true;
    }

    public function attempt(string $password): bool
    {
        $expected = (string) config('admin.password');

        if ($expected === '' || ! hash_equals($expected, $password)) {
            return false;
        }

        session()->regenerate();
        session([config('admin.session_key') => true]);

        return true;
    }

    public function logout(): void
    {
        session()->forget(config('admin.session_key'));
        session()->regenerate();
    }
}
