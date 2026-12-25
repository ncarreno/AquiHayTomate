<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventSearchIndexing
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldNoIndex($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }

    private function shouldNoIndex(Request $request): bool
    {
        return $request->is(
            'jugar',
            'jugar/*',
            'pago',
            'pago/*',
            'pase/*',
            'interno',
            'interno/*',
            'pagos/*',
        );
    }
}
