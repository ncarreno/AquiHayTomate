<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgeGateController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->session()->get(config('game.age_session_key')) === true) {
            return redirect()->route('home');
        }

        return view('age-gate');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'is_adult' => ['accepted'],
        ], [
            'is_adult.accepted' => 'Debes confirmar que tienes 18 años o más.',
        ]);

        $request->session()->put(config('game.age_session_key'), true);

        return redirect()->intended(route('home'));
    }

    public function leave(): View
    {
        return view('age-blocked');
    }
}
