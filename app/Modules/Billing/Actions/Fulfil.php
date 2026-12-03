<?php

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Billing\Models\SeasonalOffer;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Businesses\Contracts\Leads;
use App\Modules\Community\Contracts\Tickets;
use App\Modules\Listings\Contracts\ListingPromoter;
use App\Modules\Radio\Contracts\RadioAds;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Applies what was paid for. Safe to call twice (webhooks are retried): a purchase is
 * applied once; subscription renewals only move the end date forward.
 */
class Fulfil
{
    public function __construct(
        private readonly ListingPromoter $listings,
        private readonly BusinessPlans $businesses,
        private readonly Wallet $wallet,
    ) {}

    /** A boost, a pack, or the first period of a plan or of FunAsia Plus has been paid. */
    public function paid(Purchase $purchase, ?string $subscriptionRef = null, ?CarbonInterface $periodEnd = null): void
    {
        DB::transaction(function () use ($purchase, $subscriptionRef, $periodEnd) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->applied_at !== null) {
                return;
            }

            $purchase->fill(['status' => Purchase::PAID, 'paid_at' => now(), 'applied_at' => now()]);

            if ($purchase->isPlan()) {
                $end = $periodEnd ?? ($purchase->interval() === 'year' ? now()->addYear() : now()->addMonth());
                $purchase->fill(['subscription_ref' => $subscriptionRef ?? $purchase->subscription_ref, 'renews_at' => $end]);
                $this->extend($purchase, $end);

                // One subscription per business or member: an earlier one stops renewing.
                Purchase::query()->where('subject_type', $purchase->subject_type)->where('subject_id', $purchase->subject_id)
                    ->whereKeyNot($purchase->id)->where('kind', $purchase->kind)->where('status', Purchase::PAID)
                    ->update(['status' => Purchase::CANCELED, 'canceled_at' => now()]);
            } elseif ($purchase->kind === 'lead') {
                app(Leads::class)->unlock($purchase->subject_id, 'purchase');
            } elseif ($purchase->kind === 'ticket') {
                app(Tickets::class)->issue($purchase->subject_id, $purchase->id);
            } elseif ($purchase->kind === 'radio') {
                app(RadioAds::class)->markPaid($purchase->subject_id);
            } elseif ($purchase->kind === 'posting') {
                $this->listings->submitPaidDraft($purchase->subject_id);
            } elseif ($purchase->kind === 'pack') {
                $pack = $purchase->product();
                // A seasonal offer running when the checkout started (e.g. double bumps before a long weekend).
                $multiplier = SeasonalOffer::for($purchase->product, $purchase->created_at)->multiplier ?? 1;
                $this->wallet->grant($purchase->user_id, (string) $pack['product'], (int) $pack['quantity'] * $multiplier, 'pack',
                    now()->addMonths((int) config('funasia.billing.credit_months', 12)), $purchase->id);
            } else {
                $days = (int) config("funasia.billing.boosts.{$purchase->product}.days", 0);
                $this->listings->promote($purchase->subject_id, $purchase->product, $days);
            }

            $purchase->save();
        });
    }

    /** A renewal was paid: extend to the new period end. */
    public function renewed(string $subscriptionRef, CarbonInterface $periodEnd): void
    {
        $purchase = Purchase::query()->where('subscription_ref', $subscriptionRef)->where('status', Purchase::PAID)->latest('id')->first();
        if ($purchase === null) {
            return;
        }
        $purchase->update(['renews_at' => $periodEnd]);
        $this->extend($purchase, $periodEnd);
    }

    /** The subscription has ended (cancelled and the paid period is over, or payment failed for good). */
    public function ended(string $subscriptionRef): void
    {
        $purchase = Purchase::query()->where('subscription_ref', $subscriptionRef)->latest('id')->first();
        if ($purchase === null) {
            return;
        }
        $purchase->update(['status' => Purchase::CANCELED, 'canceled_at' => $purchase->canceled_at ?? now(), 'renews_at' => null]);

        if ($purchase->kind === 'membership') {
            User::query()->whereKey($purchase->subject_id)->update(['plus_until' => now()]);
        } elseif ($purchase->kind === 'pro') {
            User::query()->whereKey($purchase->subject_id)->update(['pro_until' => now()]);
        } else {
            $this->businesses->setPlan($purchase->subject_id, BusinessPlans::FREE, null);
        }
    }

    /** Push a plan's or a membership's end date (with two days' grace for late renewals). */
    private function extend(Purchase $purchase, CarbonInterface $periodEnd): void
    {
        $until = $periodEnd->copy()->addDays(2);

        if ($purchase->kind === 'membership') {
            $user = User::query()->findOrFail($purchase->subject_id);
            $user->forceFill(['plus_until' => $until])->save();
            $this->listings->highlightAllFor($user->id, $until);
            app(GrantPlusBumps::class)->forUser($user);
        } elseif ($purchase->kind === 'pro') {
            $user = User::query()->findOrFail($purchase->subject_id);
            $user->forceFill(['pro_plan' => $purchase->product, 'pro_until' => $until])->save();
            app(GrantPlusBumps::class)->proCreditsFor($user);
        } else {
            $this->businesses->setPlan($purchase->subject_id, $purchase->product, $until);
        }
    }
}
