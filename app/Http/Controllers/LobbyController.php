<?php

namespace App\Http\Controllers;

use App\Models\AccessPass;
use App\Support\GameCatalog;
use App\Support\PlaySession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LobbyController extends Controller
{
    public function __invoke(Request $request, PlaySession $playSession, GameCatalog $catalog): View
    {
        /** @var AccessPass $pass */
        $pass = $request->attributes->get('access_pass');
        $token = $request->cookie((string) config('game.cookie_name'));

        return view('lobby', [
            'pass' => $pass,
            'resumeUrl' => is_string($token) && $token !== ''
                ? route('passes.resume', ['token' => $token])
                : null,
            'sessionReady' => $playSession->isReady($pass),
            'playSession' => $playSession,
            'categories' => $catalog->categories(),
        ]);
    }
}
