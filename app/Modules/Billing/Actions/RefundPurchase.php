<?php

namespace App\Modules\Billing\Actions;

use App\Models\StaffActivity;
use App\Models\User;
use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Radio\Contracts\RadioAds;
use RuntimeException;

/**
 * A super admin pays a purchase back. The money goes back through the payment provider;
 * a subscription also stops renewing. What was bought (a Featured week, credits, Plus
 * time already used) is not taken back automatically: the refund reason says why.
 */
class RefundPurchase
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function handle(Purchase $purchase, User $staff, string $reason): void
    {
        if ($purchase->status !== Purchase::PAID || $purchase->refunded_at !== null) {
            throw new RuntimeException(__('Only paid purchases that were not refunded yet can be refunded.'));
        }

        // Paid by cash, cheque or transfer: staff return the money themselves.
        if ($purchase->provider !== 'offline') {
            $this->gateway->refund($purchase);
        }
        if ($purchase->isPlan()) {
            $this->gateway->cancelSubscription($purchase);
        }

        $purchase->forceFill([
            'status' => Purchase::REFUNDED,
            'refunded_at' => now(),
            'refund_reason' => mb_substr($reason, 0, 300),
            'refunded_by' => $staff->id,
            'canceled_at' => $purchase->isPlan() ? now() : $purchase->canceled_at,
        ])->save();

        if ($purchase->kind === 'radio') {
            app(RadioAds::class)->refunded($purchase->subject_id);
        }

        StaffActivity::record('refunded', "Refunded {$purchase->amount()} to {$purchase->user?->email} ({$purchase->label()})", $purchase);
    }
}
