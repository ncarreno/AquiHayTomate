<?php

namespace App\Http\Controllers;

use App\Actions\FulfillPendingCheckout;
use App\Models\AccessPass;
use App\Models\PendingCheckout;
use App\Payments\VerotelFlexPay;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VerotelPostbackController extends Controller
{
    public function __invoke(Request $request, FulfillPendingCheckout $fulfillPendingCheckout): Response
    {
        $flexPay = new VerotelFlexPay(
            (string) config('payments.verotel.shop_id'),
            (string) config('payments.verotel.signature_key'),
            (string) config('payments.verotel.base_url'),
        );

        if (! $flexPay->isConfigured() || ! $flexPay->signatureIsValid($request->query())) {
            return response('ERROR', 400);
        }

        if ((string) $request->query('shopID') !== $flexPay->shopId()) {
            return response('ERROR', 400);
        }

        $reference = (string) $request->query('referenceID', '');
        $checkout = PendingCheckout::query()->where('reference', $reference)->first();

        if ($checkout === null) {
            return response('ERROR', 400);
        }

        $event = (string) $request->query('event', '');

        if (in_array($event, ['credit', 'chargeback'], true)) {
            $this->refund($checkout);

            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $amount = (string) $request->query('priceAmount', '');
        $currency = (string) $request->query('priceCurrency', '');
        $expectedAmount = number_format($checkout->amount_cents / 100, 2, '.', '');

        if ($amount !== $expectedAmount || $currency !== $checkout->currency) {
            return response('ERROR', 400);
        }

        $fulfillPendingCheckout->handle($checkout, $request->query('saleID') !== null ? (string) $request->query('saleID') : null);

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }

    private function refund(PendingCheckout $checkout): void
    {
        $checkout->update([
            'status' => PendingCheckout::STATUS_REFUNDED,
            'resume_token' => null,
        ]);

        if ($checkout->access_pass_id !== null) {
            AccessPass::query()
                ->whereKey($checkout->access_pass_id)
                ->update(['expires_at' => now()]);
        }
    }
}
