<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code',
    'session_id',
    'status',
    'host_pass_id',
    'guest_pass_id',
    'expires_at',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    public function hostPass(): BelongsTo
    {
        return $this->belongsTo(AccessPass::class, 'host_pass_id');
    }

    public function guestPass(): BelongsTo
    {
        return $this->belongsTo(AccessPass::class, 'guest_pass_id');
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen() && $this->expires_at->isFuture();
    }

    public function hasGuest(): bool
    {
        return $this->guest_pass_id !== null;
    }

    /**
     * @param  Builder<Room>  $query
     * @return Builder<Room>
     */
    #[Scope]
    protected function open(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', RoomStatus::Closed)
            ->where('expires_at', '>', now());
    }
}
