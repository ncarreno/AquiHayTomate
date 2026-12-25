<?php

namespace App\Http\Controllers;

use App\Models\PendingCheckout;
use App\Support\PassCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutReturnController extends Controller
{
    public function success(Request $request, PassCookie $passCookie): View|RedirectResponse
    {
        $checkout = $this->checkoutFromRequest($request);

        if ($checkout === null) {
            return redirect()
                ->route('checkout.show')
                ->withErrors(['payment' => 'No encontramos ese pago.']);
        }

        if (! $checkout->isPaid() || ! is_string($checkout->resume_token) || $checkout->resume_token === '') {
            return view('checkout-pending', [
                'reference' => $checkout->reference,
            ]);
        }

        $pass = $checkout->accessPass;

        if ($pass === null || ! $pass->isActive()) {
            return redirect()
                ->route('checkout.show')
                ->withErrors(['payment' => 'Ese pase no está activo.']);
        }

        $passCookie->queue($checkout->resume_token, $pass);

        return redirect()
            ->route('lobby')
            ->with('resume_url', route('passes.resume', ['token' => $checkout->resume_token]));
    }

    public function decline(Request $request): RedirectResponse
    {
        $checkout = $this->checkoutFromRequest($request);

        if ($checkout !== null && $checkout->status === PendingCheckout::STATUS_PENDING) {
            $checkout->update([
                'status' => PendingCheckout::STATUS_DECLINED,
            ]);
        }

        return redirect()
            ->route('checkout.show')
            ->withErrors(['payment' => 'El pago no se ha completado.']);
    }

    private function checkoutFromRequest(Request $request): ?PendingCheckout
    {
        $reference = $request->string('reference')->toString();

        if ($reference === '') {
            $reference = $request->string('referenceID')->toString();
        }

        if ($reference === '') {
            return null;
        }

        return PendingCheckout::query()
            ->with('accessPass')
            ->where('reference', $reference)
            ->first();
    }
}
