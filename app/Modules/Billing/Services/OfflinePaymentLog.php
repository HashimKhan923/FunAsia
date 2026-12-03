<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\OfflinePayments;
use App\Modules\Billing\Models\Purchase;

class OfflinePaymentLog implements OfflinePayments
{
    public function record(int $userId, string $kind, string $product, string $subjectType, int $subjectId, string $label, int $amountCents, string $currency): void
    {
        Purchase::query()->create([
            'user_id' => $userId, 'kind' => $kind, 'product' => $product,
            'subject_type' => $subjectType, 'subject_id' => $subjectId, 'subject_label' => $label,
            'amount_cents' => $amountCents, 'currency' => $currency, 'provider' => 'offline',
            'status' => Purchase::PAID, 'paid_at' => now(), 'applied_at' => now(),
        ]);
    }
}
