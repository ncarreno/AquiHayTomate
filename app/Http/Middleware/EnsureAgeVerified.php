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
        if ($request->routeIs('age-gate.*') || $request->is('up')) {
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
}
