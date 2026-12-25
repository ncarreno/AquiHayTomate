<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameDeck;
use App\Support\AdultContentPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameDeckController extends Controller
{
    public function create(Game $game): View
    {
        return view('admin.decks.create', [
            'game' => $game,
        ]);
    }

    public function store(Request $request, Game $game, AdultContentPolicy $policy): RedirectResponse
    {
        $validated = $this->validated($request, $game);

        foreach (['name', 'description'] as $field) {
            $value = $validated[$field] ?? null;

            if (is_string($value) && ($message = $policy->violation($value)) !== null) {
                return back()->withInput()->withErrors([$field => $message]);
            }
        }

        $deck = $game->decks()->create([
            'slug' => $validated['slug'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.decks.edit', [$game, $deck])
            ->with('status', 'Mazo creado.');
    }

    public function edit(Game $game, GameDeck $deck): View
    {
        abort_unless($deck->game_id === $game->id, 404);

        $prompts = $deck->prompts()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.decks.edit', [
            'game' => $game,
            'deck' => $deck,
            'prompts' => $prompts,
        ]);
    }

    public function update(Request $request, Game $game, GameDeck $deck, AdultContentPolicy $policy): RedirectResponse
    {
        abort_unless($deck->game_id === $game->id, 404);

        $validated = $this->validated($request, $game, $deck);

        foreach (['name', 'description'] as $field) {
            $value = $validated[$field] ?? null;

            if (is_string($value) && ($message = $policy->violation($value)) !== null) {
                return back()->withInput()->withErrors([$field => $message]);
            }
        }

        $deck->update([
            'slug' => $validated['slug'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.decks.edit', [$game, $deck])
            ->with('status', 'Mazo actualizado.');
    }

    /**
     * @return array{slug: string, name: string, description: string|null, sort_order: int}
     */
    private function validated(Request $request, Game $game, ?GameDeck $deck = null): array
    {
        return $request->validate([
            'slug' => [
                'required',
                'string',
                'max:80',
                'alpha_dash',
                Rule::unique('game_decks', 'slug')
                    ->where(fn ($query) => $query->where('game_id', $game->id))
                    ->ignore($deck?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.required' => 'El mazo necesita un identificador.',
            'slug.unique' => 'Ese identificador ya existe en este juego.',
            'name.required' => 'El mazo necesita un nombre.',
        ]);
    }
}
