<?php

namespace App\Support;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Models\Game;
use App\Models\GameDeck;
use App\Models\Prompt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DeckEngine
{
    public const TOMATO_CARDS_SLUG = 'cartas-de-tomate';

    public const TRUTH_OR_DARE_SLUG = 'verdad-o-reto';

    public const NEVER_HAVE_I_EVER_SLUG = 'yo-nunca';

    public const TOMATO_DICE_SLUG = 'dados-de-tomate';

    public const DESIRE_ROULETTE_SLUG = 'ruleta-de-deseos';

    public const COUNTDOWN_SLUG = 'cuenta-atras';

    public const TRAFFIC_LIGHT_SLUG = 'semaforo';

    public const BLINDFOLD_SLUG = 'ojos-vendados';

    public const BODY_MAP_SLUG = 'mapa-del-cuerpo';

    public const FIND_THE_SPOT_SLUG = 'encuentra-el-punto';

    public const NO_HANDS_SLUG = 'sin-manos';

    public const GUIDED_MASSAGE_SLUG = 'masaje-guiado';

    public const FANTASY_BOX_SLUG = 'caja-de-fantasias';

    public const YES_LIST_SLUG = 'lista-de-sies';

    public const HOME_DATE_SLUG = 'cita-en-casa';

    public const ROLE_SWAP_SLUG = 'cambio-de-roles';

    public const SOFT_ORDERS_SLUG = 'ordenes-suaves';

    public const SHORT_SCENES_SLUG = 'escenas-cortas';

    public const PAIRED_READING_SLUG = 'lectura-a-dos';

    public const SECRET_CHALLENGES_SLUG = 'retos-secretos';

    public const SEALED_MESSAGE_SLUG = 'mensaje-sellado';

    public const ACCOMPANIED_CALL_SLUG = 'videollamada-acompanada';

    public function gameBySlug(string $slug): ?Game
    {
        return Game::query()->where('slug', $slug)->first();
    }

    public function activeDeckBySlug(Game $game, string $slug): ?GameDeck
    {
        return GameDeck::query()
            ->whereBelongsTo($game)
            ->active()
            ->where('slug', $slug)
            ->first();
    }

    /**
     * @return Collection<int, GameDeck>
     */
    public function activeDecks(Game $game): Collection
    {
        return GameDeck::query()
            ->whereBelongsTo($game)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<int>
     */
    public function shuffledPromptIds(
        Game $game,
        CardIntensity $level,
        PlaySession $playSession,
        ?GameDeck $deck = null,
    ): array {
        $maximum = $playSession->maxIntensity();

        if ($maximum === null || ! $level->isAllowedBy($maximum)) {
            return [];
        }

        return $this->playablePrompts($game, $playSession, $deck)
            ->filter(fn (Prompt $prompt): bool => $prompt->intensity === $level)
            ->shuffle()
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $excludedIds
     */
    public function drawRandomPrompt(
        Game $game,
        CardIntensity $level,
        PlaySession $playSession,
        ?GameDeck $deck = null,
        array $excludedIds = [],
    ): ?Prompt {
        $ids = array_values(array_filter(
            $this->shuffledPromptIds($game, $level, $playSession, $deck),
            fn (int $id): bool => ! in_array($id, $excludedIds, true),
        ));

        if ($ids === []) {
            return null;
        }

        return Prompt::query()->find($ids[0]);
    }

    public function promptIsPlayable(Prompt $prompt, PlaySession $playSession): bool
    {
        $maximum = $playSession->maxIntensity();

        if ($maximum === null || ! $prompt->is_active || ! $prompt->intensity->isAllowedBy($maximum)) {
            return false;
        }

        return $this->respectsLimits($prompt, $playSession);
    }

    /**
     * @param  list<int>  $excludedIds
     */
    public function findSofterPrompt(
        Game $game,
        Prompt $current,
        PlaySession $playSession,
        array $excludedIds = [],
        ?GameDeck $deck = null,
    ): ?Prompt {
        $candidates = $this->playablePrompts($game, $playSession, $deck)
            ->filter(function (Prompt $prompt) use ($current, $excludedIds): bool {
                return $prompt->intensity->rank() < $current->intensity->rank()
                    && ! in_array($prompt->id, $excludedIds, true);
            });

        if ($candidates->isEmpty()) {
            return null;
        }

        $softestRank = $candidates->max(fn (Prompt $prompt): int => $prompt->intensity->rank());

        return $candidates
            ->filter(fn (Prompt $prompt): bool => $prompt->intensity->rank() === $softestRank)
            ->shuffle()
            ->first();
    }

    /**
     * @return Collection<int, Prompt>
     */
    public function playablePrompts(Game $game, PlaySession $playSession, ?GameDeck $deck = null): Collection
    {
        $maximum = $playSession->maxIntensity();

        if ($maximum === null) {
            return collect();
        }

        $allowedIntensities = array_map(
            fn (CardIntensity $intensity): string => $intensity->value,
            CardIntensity::upTo($maximum),
        );

        return Prompt::query()
            ->whereBelongsTo($game)
            ->active()
            ->whereIn('intensity', $allowedIntensities)
            ->whereHas('deck', function (Builder $query) use ($deck): void {
                $query->active();

                if ($deck !== null) {
                    $query->whereKey($deck->id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (Prompt $prompt): bool => $this->respectsLimits($prompt, $playSession))
            ->values();
    }

    private function respectsLimits(Prompt $prompt, PlaySession $playSession): bool
    {
        $limits = $playSession->limits();
        $tags = $prompt->limit_tags ?? [];

        foreach ($tags as $tag) {
            if (! is_string($tag)) {
                continue;
            }

            if (($limits[$tag] ?? LimitChoice::Maybe->value) === LimitChoice::No->value) {
                return false;
            }
        }

        return true;
    }
}
