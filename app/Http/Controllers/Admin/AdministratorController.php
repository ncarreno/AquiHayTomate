<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CreateAdministrator;
use App\Http\Controllers\Controller;
use App\Models\Administrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdministratorController extends Controller
{
    public function index(): View
    {
        $administrators = Administrator::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('admin.administrators.index', [
            'administrators' => $administrators,
        ]);
    }

    public function create(): View
    {
        return view('admin.administrators.create');
    }

    public function store(Request $request, CreateAdministrator $createAdministrator): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique(Administrator::class, 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'El administrador necesita un nombre.',
            'email.required' => 'El administrador necesita un correo.',
            'email.email' => 'El correo no es válido.',
            'email.unique' => 'Ya existe un administrador con ese correo.',
            'password.required' => 'El administrador necesita una clave.',
            'password.confirmed' => 'La clave y su confirmación no coinciden.',
            'password.min' => 'La clave debe tener al menos 8 caracteres.',
        ]);

        $createAdministrator->handle($validated);

        return redirect()
            ->route('admin.administrators.index')
            ->with('status', 'Administrador creado.');
    }
}
