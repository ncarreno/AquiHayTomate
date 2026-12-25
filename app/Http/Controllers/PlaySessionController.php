<?php

namespace App\Http\Controllers;

use App\Support\PlaySession;
use Illuminate\Http\RedirectResponse;

class PlaySessionController extends Controller
{
    public function destroy(PlaySession $playSession): RedirectResponse
    {
        $playSession->forget();

        return redirect()->route('lobby');
    }
}
