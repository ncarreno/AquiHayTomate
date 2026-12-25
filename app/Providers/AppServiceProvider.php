<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Payments\FakePaymentGateway;
use App\Support\RoomLounge;
use App\Support\RoomMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            return match (config('payments.driver')) {
                'fake' => new FakePaymentGateway,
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
