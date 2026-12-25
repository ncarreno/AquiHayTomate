<?php

namespace App\Actions;

use App\Models\PendingCheckout;
use Illuminate\Support\Facades\DB;

class FulfillPendingCheckout
{
    public function __construct(private ActivateAccessPass $activateAccessPass) {}

    public function handle(PendingCheckout $checkout, ?string $saleId = null): PendingCheckout
    {
        return DB::transaction(function () use ($checkout, $saleId): PendingCheckout {
            $locked = PendingCheckout::query()
                ->whereKey($checkout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isPaid()) {
                return $locked;
            }

            $activated = $this->activateAccessPass->handle($locked->email);

            $locked->update([
                'status' => PendingCheckout::STATUS_PAID,
                'sale_id' => $saleId,
                'access_pass_id' => $activated['pass']->id,
                'resume_token' => $activated['token'],
                'paid_at' => now(),
            ]);

            return $locked->refresh();
        });
    }
}
