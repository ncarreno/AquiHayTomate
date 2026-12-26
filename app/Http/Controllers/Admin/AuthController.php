<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! Administrator::panelIsOpen()) {
            abort(404);
        }

        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.games.index');
        }

        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Administrator::panelIsOpen()) {
            abort(404);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Introduce el correo del administrador.',
            'email.email' => 'El correo no es válido.',
            'password.required' => 'Introduce la clave del panel.',
        ]);

        $authenticated = Auth::guard('admin')->attempt([
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
        ]);

        if (! $authenticated) {
            return back()->withErrors([
                'email' => 'El correo o la clave no son correctos.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.games.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
