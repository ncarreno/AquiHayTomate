<?php

namespace App\Http\Controllers;

use App\Support\PlaySession;
use App\Support\RoomLounge;
use Illuminate\Http\RedirectResponse;

class PlaySessionController extends Controller
{
    public function destroy(PlaySession $playSession, RoomLounge $roomLounge): RedirectResponse
    {
        $roomLounge->close();
        $playSession->forget();

        return redirect()->route('lobby');
    }
}
