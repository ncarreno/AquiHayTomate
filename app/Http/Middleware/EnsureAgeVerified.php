<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgeVerified
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isPublicAsset($request) || $request->routeIs('age-gate.*', 'legal.*') || $request->is('up')) {
            return $next($request);
        }

        if ($request->session()->get(config('game.age_session_key')) === true) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('livewire/*') || $request->is('livewire-*')) {
            abort(403, 'Debes confirmar que eres mayor de edad.');
        }

        return redirect()->guest(route('age-gate.show'));
    }

    private function isPublicAsset(Request $request): bool
    {
        return $request->is(
            'sw.js',
            'manifest.webmanifest',
            'robots.txt',
            'favicon.ico',
            'favicon.svg',
            'icons/*',
            'build/*',
            'pagos/verotel/postback',
            'manifest.webmanifest',
            'sw.js',
            'robots.txt',
        );
    }
}
