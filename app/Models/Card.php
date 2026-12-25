<?php

namespace App\Models;

use App\Enums\CardIntensity;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['intensity', 'body', 'sort_order', 'is_active'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intensity' => CardIntensity::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Card>  $query
     * @return Builder<Card>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Card>  $query
     * @return Builder<Card>
     */
    #[Scope]
    protected function intensity(Builder $query, CardIntensity $intensity): Builder
    {
        return $query->where('intensity', $intensity);
    }
}
