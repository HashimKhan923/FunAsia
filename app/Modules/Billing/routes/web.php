<?php

use App\Modules\Billing\Http\Controllers\CheckoutController;
use App\Modules\Billing\Http\Controllers\ConnectController;
use App\Modules\Billing\Http\Controllers\PromoController;
use App\Modules\Billing\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('pricing', [CheckoutController::class, 'pricing'])->name('billing.pricing');
Route::get('plus', [CheckoutController::class, 'plus'])->name('billing.plus');
Route::get('packs', [CheckoutController::class, 'pro'])->name('billing.pro');
Route::get('r/{code}', [CheckoutController::class, 'referral'])->where('code', '[A-Za-z0-9]{4,12}')->name('billing.referral');

Route::get('redeem', [PromoController::class, 'show'])->name('billing.redeem');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('redeem', [PromoController::class, 'redeem'])->middleware('throttle:10,1')->name('billing.redeem.store');
    Route::get('billing', [CheckoutController::class, 'index'])->name('billing.index');
    Route::post('billing/checkout', [CheckoutController::class, 'start'])->middleware('throttle:10,1')->name('billing.checkout');
    Route::get('billing/connect', [ConnectController::class, 'start'])->name('billing.connect');
    Route::get('billing/connect/return', [ConnectController::class, 'back'])->name('billing.connect.return');
    Route::post('billing/credits/use', [CheckoutController::class, 'useCredit'])->middleware('throttle:20,1')->name('billing.credits.use');
    Route::get('billing/{purchase}/done', [CheckoutController::class, 'done'])->name('billing.done');
    Route::post('billing/{purchase}/cancel', [CheckoutController::class, 'cancel'])->name('billing.cancel');
    Route::get('billing/{purchase}/test', [CheckoutController::class, 'testPage'])->name('billing.test');
    Route::post('billing/{purchase}/test', [CheckoutController::class, 'testPay'])->name('billing.test.pay');
});

Route::post('stripe/webhook', StripeWebhookController::class)->name('billing.webhook');
