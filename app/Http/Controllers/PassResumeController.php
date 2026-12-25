<?php

namespace App\Http\Controllers;

use App\Models\AccessPass;
use App\Support\PassCookie;
use Illuminate\Http\RedirectResponse;

class PassResumeController extends Controller
{
    public function __invoke(string $token, PassCookie $passCookie): RedirectResponse
    {
        $pass = AccessPass::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if ($pass === null || ! $pass->isActive()) {
            return redirect()
                ->route('checkout.show')
                ->withErrors(['payment' => 'Ese enlace de pase no es válido o ya ha caducado.']);
        }

        $passCookie->queue($token, $pass);

        return redirect()->route('lobby');
    }
}
