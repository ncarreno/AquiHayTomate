<?php

namespace App\Models;

use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug',
    'name',
    'category',
    'description',
    'duration_minutes',
    'material',
    'supported_modes',
    'route_name',
    'is_available',
    'sort_order',
])]
class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'supported_modes' => 'array',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function decks(): HasMany
    {
        return $this->hasMany(GameDeck::class);
    }

    public function prompts(): HasMany
    {
        return $this->hasMany(Prompt::class);
    }

    /**
     * @param  Builder<Game>  $query
     * @return Builder<Game>
     */
    #[Scope]
    protected function available(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
