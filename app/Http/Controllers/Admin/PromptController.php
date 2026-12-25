<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CardIntensity;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use App\Support\AdultContentPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromptController extends Controller
{
    public function create(Game $game, GameDeck $deck): View
    {
        abort_unless($deck->game_id === $game->id, 404);

        return view('admin.prompts.create', [
            'game' => $game,
            'deck' => $deck,
            'intensities' => CardIntensity::cases(),
            'limits' => config('game.limits'),
        ]);
    }

    public function store(Request $request, Game $game, GameDeck $deck, AdultContentPolicy $policy): RedirectResponse
    {
        abort_unless($deck->game_id === $game->id, 404);

        $validated = $this->validated($request);

        if (($message = $policy->violation($validated['body'])) !== null) {
            return back()->withInput()->withErrors(['body' => $message]);
        }

        $deck->prompts()->create([
            'game_id' => $game->id,
            'intensity' => $validated['intensity'],
            'body' => $validated['body'],
            'limit_tags' => $validated['limit_tags'] ?? [],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.decks.edit', [$game, $deck])
            ->with('status', 'Carta creada.');
    }

    public function edit(Game $game, GameDeck $deck, Prompt $prompt): View
    {
        $this->ensurePromptBelongs($game, $deck, $prompt);

        return view('admin.prompts.edit', [
            'game' => $game,
            'deck' => $deck,
            'prompt' => $prompt,
            'intensities' => CardIntensity::cases(),
            'limits' => config('game.limits'),
        ]);
    }

    public function update(Request $request, Game $game, GameDeck $deck, Prompt $prompt, AdultContentPolicy $policy): RedirectResponse
    {
        $this->ensurePromptBelongs($game, $deck, $prompt);

        $validated = $this->validated($request);

        if (($message = $policy->violation($validated['body'])) !== null) {
            return back()->withInput()->withErrors(['body' => $message]);
        }

        $prompt->update([
            'intensity' => $validated['intensity'],
            'body' => $validated['body'],
            'limit_tags' => $validated['limit_tags'] ?? [],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.decks.edit', [$game, $deck])
            ->with('status', 'Carta actualizada.');
    }

    /**
     * @return array{intensity: string, body: string, limit_tags?: list<string>, sort_order: int}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'intensity' => ['required', Rule::enum(CardIntensity::class)],
            'body' => ['required', 'string', 'max:2000'],
            'limit_tags' => ['nullable', 'array'],
            'limit_tags.*' => ['string', Rule::in(array_keys(config('game.limits')))],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'body.required' => 'La carta necesita un texto.',
            'intensity.required' => 'Elige una intensidad.',
            'limit_tags.*.in' => 'Esa etiqueta de límite no existe.',
        ]);
    }

    private function ensurePromptBelongs(Game $game, GameDeck $deck, Prompt $prompt): void
    {
        abort_unless($deck->game_id === $game->id && $prompt->game_deck_id === $deck->id, 404);
    }
}
