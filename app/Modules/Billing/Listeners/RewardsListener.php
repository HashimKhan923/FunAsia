<?php

namespace App\Modules\Billing\Listeners;

use App\Models\User;
use App\Modules\Billing\Notifications\LaunchGift;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Listings\Events\ListingWentLive;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;

/**
 * Welcome credit (a free Featured week once the email is verified) and referral rewards
 * (a free Featured week each, when the invited friend's first ad goes live).
 */
class RewardsListener
{
    public const SESSION_KEY = 'referral_code';

    public function __construct(private readonly Wallet $wallet) {}

    public function onVerified(Verified $event): void
    {
        $user = $event->user;
        if ($user instanceof User && ! $this->wallet->hasEverHad($user->id, 'welcome')) {
            $this->wallet->grant($user->id, 'feature', 1, 'welcome', now()->addDays((int) config('funasia.billing.welcome_feature_days', 90)));
        }
    }

    /** Remember who invited a new member (the code came in through /r/{code}). */
    public function onRegistered(Registered $event): void
    {
        $user = $event->user;
        $code = session()->pull(self::SESSION_KEY);
        if (! $user instanceof User || ! is_string($code)) {
            return;
        }

        $referrer = User::query()->where('referral_code', $code)->first();
        if ($referrer !== null && $referrer->id !== $user->id) {
            $user->forceFill(['referred_by_id' => $referrer->id])->save();
        }
    }

    public function onListingWentLive(ListingWentLive $event): void
    {
        if (! $event->firstTime) {
            return;
        }

        $this->launchOffer($event);

        $user = User::query()->find($event->ownerId);
        if ($user === null || $user->referred_by_id === null || $user->referral_rewarded_at !== null) {
            return;
        }

        $expires = now()->addMonths((int) config('funasia.billing.credit_months', 12));
        $this->wallet->grant($user->id, 'feature', 1, 'referral', $expires);
        $this->wallet->grant($user->referred_by_id, 'feature', 1, 'referral', $expires);
        $user->forceFill(['referral_rewarded_at' => now()])->save();
    }

    /** The first posters in each hub: free bumps and a free month of Plus, once per member. */
    private function launchOffer(ListingWentLive $event): void
    {
        $offer = (array) config('funasia.billing.launch_offer');
        if (! ($offer['enabled'] ?? false) || $event->metroId === null) {
            return;
        }

        $granted = DB::transaction(function () use ($event, $offer) {
            if (DB::table('launch_offer_grants')->where('user_id', $event->ownerId)->exists()
                || DB::table('launch_offer_grants')->where('metro_id', $event->metroId)->lockForUpdate()->count() >= (int) $offer['per_metro']) {
                return false;
            }
            DB::table('launch_offer_grants')->insert(['user_id' => $event->ownerId, 'metro_id' => $event->metroId, 'created_at' => now(), 'updated_at' => now()]);

            return true;
        });
        $user = $granted ? User::query()->find($event->ownerId) : null;
        if ($user === null) {
            return;
        }

        $this->wallet->grant($user->id, 'bump', (int) $offer['bumps'], 'launch', now()->addMonths((int) config('funasia.billing.credit_months', 12)));
        $from = $user->plus_until !== null && $user->plus_until->isFuture() ? $user->plus_until : now();
        $user->forceFill(['plus_until' => $from->copy()->addDays((int) $offer['plus_days'])])->save();
        $user->notify(new LaunchGift((int) $offer['bumps'], (int) $offer['plus_days']));
    }
}
