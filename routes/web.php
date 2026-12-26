<?php

use App\Http\Controllers\Admin\AdministratorController as AdminAdministratorController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\GameController as AdminGameController;
use App\Http\Controllers\Admin\GameDeckController as AdminGameDeckController;
use App\Http\Controllers\Admin\PromptController as AdminPromptController;
use App\Http\Controllers\AgeGateController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutReturnController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LobbyController;
use App\Http\Controllers\PassResumeController;
use App\Http\Controllers\PlaySessionController;
use App\Http\Controllers\VerotelPostbackController;
use App\Http\Middleware\EnsureActivePass;
use App\Http\Middleware\EnsureAdminAuthenticated;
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

Route::get('/manifest.webmanifest', function () {
    return response((string) file_get_contents(public_path('manifest.webmanifest')), 200, [
        'Content-Type' => 'application/manifest+json',
    ]);
})->name('pwa.manifest');
Route::get('/sw.js', function () {
    return response((string) file_get_contents(public_path('sw.js')), 200, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/',
    ]);
})->name('pwa.service-worker');
Route::get('/robots.txt', function () {
    return response((string) file_get_contents(public_path('robots.txt')), 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('robots');

Route::get('/edad', [AgeGateController::class, 'show'])->name('age-gate.show');
Route::post('/edad', [AgeGateController::class, 'store'])
    ->middleware('throttle:age-gate')
    ->name('age-gate.store');
Route::get('/solo-adultos', [AgeGateController::class, 'leave'])->name('age-gate.leave');

Route::get('/pagos/verotel/postback', VerotelPostbackController::class)
    ->middleware('throttle:verotel-postback')
    ->name('payments.verotel.postback');

Route::middleware(EnsureAgeVerified::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/aviso-legal', [LegalController::class, 'notice'])->name('legal.notice');
    Route::get('/privacidad', [LegalController::class, 'privacy'])->name('legal.privacy');
    Route::get('/cookies', [LegalController::class, 'cookies'])->name('legal.cookies');
    Route::get('/condiciones', [LegalController::class, 'terms'])->name('legal.terms');

    Route::get('/pago', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/pago', [CheckoutController::class, 'store'])
        ->middleware('throttle:checkout')
        ->name('checkout.store');
    Route::get('/pago/exito', [CheckoutReturnController::class, 'success'])->name('checkout.success');
    Route::get('/pago/rechazado', [CheckoutReturnController::class, 'decline'])->name('checkout.decline');

    Route::get('/pase/{token}', PassResumeController::class)
        ->middleware('throttle:pass-resume')
        ->name('passes.resume');

    Route::prefix('interno')->name('admin.')->group(function (): void {
        Route::get('/entrar', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/entrar', [AdminAuthController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
        Route::post('/salir', [AdminAuthController::class, 'destroy'])->name('logout');

        Route::middleware(EnsureAdminAuthenticated::class)->group(function (): void {
            Route::get('/', [AdminGameController::class, 'index'])->name('games.index');
            Route::get('/juegos/{game}', [AdminGameController::class, 'edit'])->name('games.edit');
            Route::put('/juegos/{game}', [AdminGameController::class, 'update'])->name('games.update');

            Route::get('/juegos/{game}/mazos/nuevo', [AdminGameDeckController::class, 'create'])->name('decks.create');
            Route::post('/juegos/{game}/mazos', [AdminGameDeckController::class, 'store'])->name('decks.store');
            Route::get('/juegos/{game}/mazos/{deck}', [AdminGameDeckController::class, 'edit'])->name('decks.edit');
            Route::put('/juegos/{game}/mazos/{deck}', [AdminGameDeckController::class, 'update'])->name('decks.update');

            Route::get('/juegos/{game}/mazos/{deck}/cartas/nueva', [AdminPromptController::class, 'create'])->name('prompts.create');
            Route::post('/juegos/{game}/mazos/{deck}/cartas', [AdminPromptController::class, 'store'])->name('prompts.store');
            Route::get('/juegos/{game}/mazos/{deck}/cartas/{prompt}', [AdminPromptController::class, 'edit'])->name('prompts.edit');
            Route::put('/juegos/{game}/mazos/{deck}/cartas/{prompt}', [AdminPromptController::class, 'update'])->name('prompts.update');

            Route::get('/administradores', [AdminAdministratorController::class, 'index'])->name('administrators.index');
            Route::get('/administradores/nuevo', [AdminAdministratorController::class, 'create'])->name('administrators.create');
            Route::post('/administradores', [AdminAdministratorController::class, 'store'])->name('administrators.store');
        });
    });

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
