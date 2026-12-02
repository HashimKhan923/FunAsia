<?php

namespace App\Modules\Businesses\Contracts;

/** Used by the Billing module to charge for and open request-a-quote leads. */
interface Leads
{
    /**
     * Check a business may take this request, and hold a pending unlock for payment.
     * Returns its id, or null when the request is not available to this owner's business.
     */
    public function prepareUnlock(int $quoteRequestId, int $businessId, int $ownerId): ?int;

    /**
     * A lead waiting for payment, or null.
     *
     * @return array{owner_id: int, price_cents: int, currency: string, label: string}|null
     */
    public function pendingUnlock(int $unlockId): ?array;

    /** Payment arrived: open the contact details and tell the requester. */
    public function unlock(int $unlockId, string $paidWith): bool;
}
