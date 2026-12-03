<?php

namespace App\Modules\Radio\Contracts;

/** What Billing needs to take payment for a voice ad. */
interface RadioAds
{
    /**
     * An approved ad waiting for payment, or null.
     *
     * @return array{owner_id: int, label: string, package: string, amount_cents: int, currency: string}|null
     */
    public function awaitingPayment(int $campaignId): ?array;

    public function markPaid(int $campaignId): void;

    /** Payment returned: take the ad off air. */
    public function refunded(int $campaignId): void;
}
