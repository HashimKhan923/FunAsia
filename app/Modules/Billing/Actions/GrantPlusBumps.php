<?php

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Models\Credit;
use App\Modules\Billing\Services\Wallet;

/**
 * Monthly credits that come with a subscription, for monthly and yearly payers alike:
 * FunAsia Plus (3 bumps) and the Recruiter, Landlord and Dealer packs (their posting credits).
 */
class GrantPlusBumps
{
    public function __construct(private readonly Wallet $wallet) {}

    /** Grants this month's Plus bumps unless they were granted in the last 30 days. */
    public function forUser(User $user): bool
    {
        if (! $user->isPlus() || $this->grantedRecently($user, 'plus')) {
            return false;
        }

        $this->wallet->grant($user->id, 'bump', (int) config('funasia.billing.plus_monthly_bumps', 3), 'plus', now()->addDays(31));

        return true;
    }

    /** Grants this month's pro-pack credits (e.g. 10 job posts + 2 Featured weeks). */
    public function proCreditsFor(User $user): bool
    {
        $plan = $user->activeProPlan();
        if ($plan === null || $this->grantedRecently($user, 'pro')) {
            return false;
        }

        foreach (config("funasia.billing.pro.{$plan}.credits", []) as $product => $quantity) {
            $this->wallet->grant($user->id, (string) $product, (int) $quantity, 'pro', now()->addDays(31));
        }

        return true;
    }

    private function grantedRecently(User $user, string $source): bool
    {
        return Credit::query()->where('user_id', $user->id)->where('source', $source)
            ->where('created_at', '>', now()->subDays(30))->exists();
    }
}
