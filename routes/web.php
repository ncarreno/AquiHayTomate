<?php

use App\Http\Controllers\AgeGateController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LobbyController;
use App\Http\Controllers\PassResumeController;
use App\Http\Controllers\PlaySessionController;
use App\Http\Middleware\EnsureActivePass;
use App\Http\Middleware\EnsureAgeVerified;
use App\Http\Middleware\EnsurePlaySession;
use App\Http\Middleware\EnsureRoomMembership;
use App\Livewire\AccompaniedCallGame;
use App\Livewire\BlindfoldGame;
use App\Livewire\BodyMapGame;
use App\Livewire\CardGame;
use App\Livewire\CountdownGame;
use App\Livewire\DesireRouletteGame;
use App\Livewire\FantasyBoxGame;
use App\Livewire\FindTheSpotGame;
use App\Livewire\GuidedMassageGame;
use App\Livewire\HomeDateGame;
use App\Livewire\NeverHaveIEverGame;
use App\Livewire\NoHandsGame;
use App\Livewire\PairedReadingGame;
use App\Livewire\RoleSwapGame;
use App\Livewire\RoomLobby;
use App\Livewire\SealedMessageGame;
use App\Livewire\SecretChallengesGame;
use App\Livewire\SessionConsent;
use App\Livewire\ShortScenesGame;
use App\Livewire\SoftOrdersGame;
use App\Livewire\TomatoDiceGame;
use App\Livewire\TrafficLightGame;
use App\Livewire\TruthOrDareGame;
use App\Livewire\YesListGame;
use Illuminate\Support\Facades\Route;

Route::get('/edad', [AgeGateController::class, 'show'])->name('age-gate.show');
Route::post('/edad', [AgeGateController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('age-gate.store');
Route::get('/solo-adultos', [AgeGateController::class, 'leave'])->name('age-gate.leave');

Route::middleware(EnsureAgeVerified::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/aviso-legal', [LegalController::class, 'notice'])->name('legal.notice');
    Route::get('/privacidad', [LegalController::class, 'privacy'])->name('legal.privacy');

    Route::get('/pago', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/pago', [CheckoutController::class, 'store'])
        ->middleware('throttle:8,1')
        ->name('checkout.store');

    Route::get('/pase/{token}', PassResumeController::class)
        ->middleware('throttle:10,1')
        ->name('passes.resume');

    Route::middleware(EnsureActivePass::class)->group(function (): void {
        Route::get('/jugar', LobbyController::class)->name('lobby');
        Route::livewire('/jugar/consentimiento', SessionConsent::class)->name('session.consent');
        Route::post('/jugar/sesion/cerrar', [PlaySessionController::class, 'destroy'])->name('session.destroy');
        Route::livewire('/jugar/sala', RoomLobby::class)->name('rooms.lobby');

        Route::middleware(EnsurePlaySession::class)->group(function (): void {
            Route::livewire('/jugar/cartas', CardGame::class)->name('games.cards');
            Route::livewire('/jugar/verdad-o-reto', TruthOrDareGame::class)->name('games.truth-or-dare');
            Route::livewire('/jugar/yo-nunca', NeverHaveIEverGame::class)->name('games.never-have-i-ever');
            Route::livewire('/jugar/dados', TomatoDiceGame::class)->name('games.dice');
            Route::livewire('/jugar/ruleta', DesireRouletteGame::class)->name('games.roulette');
            Route::livewire('/jugar/cuenta-atras', CountdownGame::class)->name('games.countdown');
            Route::livewire('/jugar/semaforo', TrafficLightGame::class)->name('games.traffic-light');
            Route::livewire('/jugar/ojos-vendados', BlindfoldGame::class)->name('games.blindfold');
            Route::livewire('/jugar/mapa-del-cuerpo', BodyMapGame::class)->name('games.body-map');
            Route::livewire('/jugar/encuentra-el-punto', FindTheSpotGame::class)->name('games.find-the-spot');
            Route::livewire('/jugar/sin-manos', NoHandsGame::class)->name('games.no-hands');
            Route::livewire('/jugar/masaje-guiado', GuidedMassageGame::class)->name('games.guided-massage');
            Route::livewire('/jugar/caja-de-fantasias', FantasyBoxGame::class)->name('games.fantasy-box');
            Route::livewire('/jugar/lista-de-sies', YesListGame::class)->name('games.yes-list');
            Route::livewire('/jugar/cita-en-casa', HomeDateGame::class)->name('games.home-date');
            Route::livewire('/jugar/cambio-de-roles', RoleSwapGame::class)->name('games.role-swap');
            Route::livewire('/jugar/ordenes-suaves', SoftOrdersGame::class)->name('games.soft-orders');
            Route::livewire('/jugar/escenas-cortas', ShortScenesGame::class)->name('games.short-scenes');
            Route::livewire('/jugar/lectura-a-dos', PairedReadingGame::class)->name('games.paired-reading');

            Route::middleware(EnsureRoomMembership::class)->group(function (): void {
                Route::livewire('/jugar/retos-secretos', SecretChallengesGame::class)->name('games.secret-challenges');
                Route::livewire('/jugar/mensaje-sellado', SealedMessageGame::class)->name('games.sealed-message');
                Route::livewire('/jugar/videollamada-acompanada', AccompaniedCallGame::class)->name('games.accompanied-call');
            });
        });
    });
});
