<?php

namespace App\Modules\Billing\Contracts;

/** Whether an organiser can be paid for tickets (a ready Stripe Connect account). */
interface Payouts
{
    public function isReady(int $userId): bool;

    /** Where "Get paid for tickets" sends the organiser. */
    public function onboardingUrl(): string;
}
