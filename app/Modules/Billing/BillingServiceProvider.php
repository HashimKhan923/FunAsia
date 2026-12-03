<?php

namespace App\Modules\Billing;

use App\Modules\Billing\Console\FeaturedGuarantee;
use App\Modules\Billing\Console\GrantPlusBumpsCommand;
use App\Modules\Billing\Contracts\Credits;
use App\Modules\Billing\Contracts\OfflinePayments;
use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\Payouts;
use App\Modules\Billing\Http\Controllers\ConnectController;
use App\Modules\Billing\Listeners\RewardsListener;
use App\Modules\Billing\Services\BillingPersonalData;
use App\Modules\Billing\Services\OfflinePaymentLog;
use App\Modules\Billing\Services\StripeGateway;
use App\Modules\Billing\Services\TestGateway;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Listings\Events\ListingWentLive;
use App\Modules\ModuleServiceProvider;
use App\Support\Privacy\PersonalData;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;

/**
 * Paid plans and promotions (research doc, phase 6; earning strategy, steps 1–2).
 * Stripe when STRIPE_SECRET is set; otherwise a test checkout outside production,
 * and payments switched off in production.
 */
class BillingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([BillingPersonalData::class], PersonalData::TAG);
        $this->app->bind(Credits::class, Wallet::class);
        $this->app->bind(OfflinePayments::class, OfflinePaymentLog::class);
        $this->app->bind(Payouts::class, ConnectController::class);
        $this->app->bind(PaymentGateway::class, fn () => filled(config('funasia.billing.stripe.secret'))
            ? new StripeGateway
            : new TestGateway);
    }

    protected function bootModule(): void
    {
        // <x-billing::promote-listing /> and <x-billing::business-plans /> for other modules' pages.
        Blade::anonymousComponentPath($this->modulePath('resources/views/components'), 'billing');

        // Welcome Featured week, and referral rewards.
        Event::listen(Verified::class, [RewardsListener::class, 'onVerified']);
        Event::listen(Registered::class, [RewardsListener::class, 'onRegistered']);
        Event::listen(ListingWentLive::class, [RewardsListener::class, 'onListingWentLive']);

        if ($this->app->runningInConsole()) {
            $this->commands([FeaturedGuarantee::class, GrantPlusBumpsCommand::class]);
        }
    }
}
