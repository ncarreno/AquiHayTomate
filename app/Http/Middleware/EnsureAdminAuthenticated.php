<?php

namespace App\Http\Middleware;

use App\Models\Administrator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Administrator::panelIsOpen()) {
            abort(404);
        }

        if (Auth::guard('admin')->check()) {
            return $next($request);
        }

        return redirect()->guest(route('admin.login'));
    }
}
