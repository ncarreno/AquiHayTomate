<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Support\AdultContentPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        $games = Game::query()
            ->withCount(['decks', 'prompts'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.games.index', [
            'games' => $games,
        ]);
    }

    public function edit(Game $game): View
    {
        $game->load(['decks' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        return view('admin.games.edit', [
            'game' => $game,
            'categories' => config('game.categories'),
        ]);
    }

    public function update(Request $request, Game $game, AdultContentPolicy $policy): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', Rule::in(array_keys(config('game.categories')))],
            'description' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'material' => ['nullable', 'string', 'max:120'],
            'is_available' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.required' => 'El juego necesita un nombre.',
            'description.required' => 'El juego necesita una descripción.',
            'category.in' => 'Elige una categoría del catálogo.',
        ]);

        foreach (['name', 'description', 'material'] as $field) {
            $value = $validated[$field] ?? null;

            if (is_string($value) && ($message = $policy->violation($value)) !== null) {
                return back()->withInput()->withErrors([$field => $message]);
            }
        }

        $game->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'duration_minutes' => $validated['duration_minutes'] ?? null,
            'material' => $validated['material'] ?? null,
            'is_available' => $request->boolean('is_available'),
            'sort_order' => $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.games.edit', $game)
            ->with('status', 'Juego actualizado.');
    }
}
