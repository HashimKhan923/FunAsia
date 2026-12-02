<?php

namespace App\Modules\Community\Contracts;

/** Used by the Billing module to charge for ticket orders and issue the tickets. */
interface Tickets
{
    /**
     * A ticket order waiting for payment, or null.
     *
     * @return array{buyer_id: int, organiser_id: int, total_cents: int, fee_cents: int, currency: string, label: string}|null
     */
    public function pendingOrder(int $orderId): ?array;

    /** Payment arrived: mark the order paid and create its QR tickets. */
    public function issue(int $orderId, ?int $purchaseId = null): void;
}
