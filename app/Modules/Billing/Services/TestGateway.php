<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Models\ConnectAccount;
use App\Modules\Billing\Models\Purchase;
use Illuminate\Support\Str;

/**
 * Local and automated-test checkout, used only when no Stripe key is set and the app
 * is not in production. It shows a clearly marked "test payment" page; no money moves.
 */
class TestGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'test';
    }

    public function isAvailable(): bool
    {
        return ! app()->isProduction();
    }

    public function checkoutUrl(Purchase $purchase): string
    {
        return route('billing.test', $purchase);
    }

    public function cancelSubscription(Purchase $purchase): void
    {
        // Nothing to call: the plan simply does not renew.
    }

    public function refund(Purchase $purchase): void
    {
        // No money moved in test mode.
    }

    public function createConnectAccount(string $email, string $country): string
    {
        return 'acct_test_'.Str::lower(Str::random(12));
    }

    public function connectOnboardingUrl(ConnectAccount $account, string $returnUrl): string
    {
        return $returnUrl; // no onboarding form in test mode
    }

    public function connectChargesEnabled(ConnectAccount $account): bool
    {
        return true;
    }
}
