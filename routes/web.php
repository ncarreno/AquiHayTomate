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
use App\Livewire\CardGame;
use App\Livewire\SessionConsent;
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

        Route::middleware(EnsurePlaySession::class)->group(function (): void {
            Route::livewire('/jugar/cartas', CardGame::class)->name('games.cards');
        });
    });
});
