<?php

namespace App\Http\Middleware;

use App\Support\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function __construct(private AdminAuth $adminAuth) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->adminAuth->enabled()) {
            abort(404);
        }

        if ($this->adminAuth->check()) {
            return $next($request);
        }

        return redirect()->guest(route('admin.login'));
    }
}
