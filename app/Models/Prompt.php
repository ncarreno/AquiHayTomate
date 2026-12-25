<?php

namespace App\Models;

use App\Enums\CardIntensity;
use Database\Factories\PromptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['game_id', 'game_deck_id', 'intensity', 'body', 'limit_tags', 'sort_order', 'is_active'])]
class Prompt extends Model
{
    /** @use HasFactory<PromptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intensity' => CardIntensity::class,
            'limit_tags' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(GameDeck::class, 'game_deck_id');
    }

    /**
     * @param  Builder<Prompt>  $query
     * @return Builder<Prompt>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Prompt>  $query
     * @return Builder<Prompt>
     */
    #[Scope]
    protected function intensity(Builder $query, CardIntensity $intensity): Builder
    {
        return $query->where('intensity', $intensity);
    }
}
