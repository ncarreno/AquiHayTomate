<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Payments\FakePaymentGateway;
use App\Payments\VerotelFlexPay;
use App\Payments\VerotelPaymentGateway;
use App\Support\RoomLounge;
use App\Support\RoomMember;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            return match (config('payments.driver')) {
                'verotel' => new VerotelPaymentGateway(new VerotelFlexPay(
                    (string) config('payments.verotel.shop_id'),
                    (string) config('payments.verotel.signature_key'),
                    (string) config('payments.verotel.base_url'),
                )),
                default => new FakePaymentGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        RateLimiter::for('age-gate', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(8)->by($request->ip());
        });

        RateLimiter::for('pass-resume', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::transliterate(
                Str::lower($request->string('email')).'|'.$request->ip()
            ));
        });

        RateLimiter::for('verotel-postback', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        Auth::viaRequest('room-member', function (Request $request): ?RoomMember {
            $roomLounge = app(RoomLounge::class);
            $room = $roomLounge->current();
            $seat = $roomLounge->seat();

            if ($room === null || $seat === null) {
                return null;
            }

            return new RoomMember($room->id, $seat);
        });
    }
}
