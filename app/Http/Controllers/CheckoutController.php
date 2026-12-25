<?php

namespace App\Http\Controllers;

use App\Actions\ActivateAccessPass;
use App\Contracts\PaymentGateway;
use App\Models\PendingCheckout;
use App\Support\PassCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(Request $request, PassCookie $passCookie, PaymentGateway $paymentGateway): View|RedirectResponse
    {
        if ($passCookie->current($request) !== null) {
            return redirect()->route('lobby');
        }

        return view('checkout', [
            'priceEuros' => number_format(((int) config('game.pass_price_cents')) / 100, 2, ',', ''),
            'hours' => (int) config('game.pass_hours'),
            'usesFakePayments' => $paymentGateway->driver() === 'fake' && $paymentGateway->isReady(),
            'paymentsReady' => $paymentGateway->isReady(),
            'paymentDriver' => $paymentGateway->driver(),
        ]);
    }

    public function store(
        Request $request,
        PaymentGateway $paymentGateway,
        ActivateAccessPass $activateAccessPass,
        PassCookie $passCookie,
    ): RedirectResponse {
        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
            'accept_terms' => ['accepted'],
        ], [
            'email.email' => 'Introduce un email válido o déjalo en blanco.',
            'accept_terms.accepted' => 'Debes aceptar las condiciones para continuar.',
        ]);

        if (! $paymentGateway->isReady()) {
            return back()
                ->withInput()
                ->withErrors(['payment' => 'El cobro real aún no está configurado.']);
        }

        if (! $paymentGateway->chargesImmediately()) {
            $checkout = PendingCheckout::query()->create([
                'reference' => (string) Str::uuid(),
                'email' => $validated['email'] ?? null,
                'amount_cents' => (int) config('game.pass_price_cents'),
                'currency' => (string) config('game.pass_currency'),
                'status' => PendingCheckout::STATUS_PENDING,
            ]);

            return redirect()->away($paymentGateway->checkoutRedirectUrl($checkout));
        }

        $result = $paymentGateway->charge(
            (int) config('game.pass_price_cents'),
            (string) config('game.pass_currency'),
            $validated['email'] ?? null,
        );

        if (! $result->successful) {
            return back()
                ->withInput()
                ->withErrors(['payment' => $result->message ?? 'No se ha podido completar el pago.']);
        }

        $activated = $activateAccessPass->handle($validated['email'] ?? null);
        $passCookie->queue($activated['token'], $activated['pass']);

        return redirect()
            ->route('lobby')
            ->with('resume_url', route('passes.resume', ['token' => $activated['token']]));
    }
}
