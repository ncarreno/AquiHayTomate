<?php

namespace App\Http\Middleware;

use App\Support\PassCookie;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePass
{
    public function __construct(private PassCookie $passCookie) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pass = $this->passCookie->current($request);

        if ($pass !== null) {
            $request->attributes->set('access_pass', $pass);

            return $next($request);
        }

        $this->passCookie->forget();

        if ($request->expectsJson() || $request->is('livewire/*') || $request->is('livewire-*')) {
            abort(403, 'Tu pase de 24 horas no está activo.');
        }

        return redirect()->route('checkout.show');
    }
}
