<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(AdminAuth $adminAuth): View|RedirectResponse
    {
        if (! $adminAuth->enabled()) {
            abort(404);
        }

        if ($adminAuth->check()) {
            return redirect()->route('admin.games.index');
        }

        return view('admin.login');
    }

    public function store(Request $request, AdminAuth $adminAuth): RedirectResponse
    {
        if (! $adminAuth->enabled()) {
            abort(404);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Introduce la clave del panel.',
        ]);

        if (! $adminAuth->attempt($validated['password'])) {
            return back()->withErrors([
                'password' => 'La clave del panel no es correcta.',
            ]);
        }

        return redirect()->intended(route('admin.games.index'));
    }

    public function destroy(AdminAuth $adminAuth): RedirectResponse
    {
        $adminAuth->logout();

        return redirect()->route('admin.login');
    }
}
