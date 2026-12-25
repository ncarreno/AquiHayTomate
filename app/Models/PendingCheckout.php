<?php

namespace App\Models;

use Database\Factories\PendingCheckoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference',
    'email',
    'amount_cents',
    'currency',
    'status',
    'sale_id',
    'access_pass_id',
    'resume_token',
    'paid_at',
])]
#[Hidden(['resume_token'])]
class PendingCheckout extends Model
{
    /** @use HasFactory<PendingCheckoutFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_REFUNDED = 'refunded';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'resume_token' => 'encrypted',
            'paid_at' => 'datetime',
        ];
    }

    public function accessPass(): BelongsTo
    {
        return $this->belongsTo(AccessPass::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
