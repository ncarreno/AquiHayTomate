<?php

namespace App\Http\Middleware;

use App\Models\AccessPass;
use App\Support\PlaySession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlaySession
{
    public function __construct(private PlaySession $playSession) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pass = $request->attributes->get('access_pass');

        if ($pass instanceof AccessPass && $this->playSession->isReady($pass)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('livewire/*') || $request->is('livewire-*')) {
            abort(403, 'Completad el consentimiento antes de jugar.');
        }

        return redirect()->route('session.consent');
    }
}
