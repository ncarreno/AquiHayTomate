<?php

namespace App\Http\Controllers;

use App\Support\PassCookie;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, PassCookie $passCookie): View
    {
        return view('home', [
            'pass' => $passCookie->current($request),
            'priceEuros' => number_format(((int) config('game.pass_price_cents')) / 100, 2, ',', ''),
            'hours' => (int) config('game.pass_hours'),
        ]);
    }
}
