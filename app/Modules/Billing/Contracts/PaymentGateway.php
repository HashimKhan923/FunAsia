<?php

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\Models\ConnectAccount;
use App\Modules\Billing\Models\Purchase;

interface PaymentGateway
{
    /** Provider name stored on purchases: 'stripe' or 'test'. */
    public function name(): string;

    /** Whether payments can be taken at all (a Stripe key, or the local test gateway). */
    public function isAvailable(): bool;

    /** Start paying for a purchase; returns the URL to send the buyer to. */
    public function checkoutUrl(Purchase $purchase): string;

    /** Stop a plan's renewal at the end of the paid period. */
    public function cancelSubscription(Purchase $purchase): void;

    /** Pay the whole purchase back to the buyer (staff refunds). Throws when the provider refuses. */
    public function refund(Purchase $purchase): void;

    /** Start or continue an organiser's payout-account setup; returns the URL to send them to. */
    public function connectOnboardingUrl(ConnectAccount $account, string $returnUrl): string;

    /** Create the payout account for an organiser; returns its provider id. */
    public function createConnectAccount(string $email, string $country): string;

    /** Re-read whether the payout account can take payments. */
    public function connectChargesEnabled(ConnectAccount $account): bool;
}
