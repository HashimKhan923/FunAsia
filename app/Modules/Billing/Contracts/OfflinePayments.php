<?php

namespace App\Modules\Billing\Contracts;

interface OfflinePayments
{
    /** Record money staff took by cash, cheque or bank transfer, so it counts in Payments and revenue. */
    public function record(int $userId, string $kind, string $product, string $subjectType, int $subjectId, string $label, int $amountCents, string $currency): void;
}
