<?php

namespace App\Models;

use Database\Factories\AccessPassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['token_hash', 'email', 'amount_cents', 'currency', 'paid_at', 'expires_at'])]
#[Hidden(['token_hash'])]
class AccessPass extends Model
{
    /** @use HasFactory<AccessPassFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->expires_at->isFuture();
    }

    public function remainingLabel(): string
    {
        $seconds = max(0, $this->expires_at->getTimestamp() - now()->getTimestamp());
        $minutes = intdiv($seconds, 60);
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours > 0) {
            return "Os quedan {$hours} h {$rest} min";
        }

        return "Os quedan {$rest} min";
    }

    /**
     * @param  Builder<AccessPass>  $query
     * @return Builder<AccessPass>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }
}
