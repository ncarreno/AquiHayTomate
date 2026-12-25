<?php

namespace App\Http\Controllers;

use App\Models\AccessPass;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LobbyController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var AccessPass $pass */
        $pass = $request->attributes->get('access_pass');

        return view('lobby', [
            'pass' => $pass,
        ]);
    }
}
