<?php

namespace App\Modules\Businesses\Services;

use App\Modules\Businesses\Contracts\Leads;
use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Models\LeadUnlock;
use App\Modules\Businesses\Models\QuoteRequest;
use App\Modules\Businesses\Notifications\BusinessInterested;
use Illuminate\Support\Facades\DB;

class LeadService implements Leads
{
    public function prepareUnlock(int $quoteRequestId, int $businessId, int $ownerId): ?int
    {
        $business = Business::query()->visible()->whereKey($businessId)->where('owner_id', $ownerId)->whereNotNull('verified_at')->first();
        $request = QuoteRequest::query()->available()->find($quoteRequestId);
        if ($business === null || $request === null || $request->category !== $business->category || $request->user_id === $ownerId) {
            return null;
        }

        // Within reach of the business.
        $near = Business::query()->whereKey($business->id)
            ->nearby($request->latitude, $request->longitude, (float) config('funasia.billing.leads.radius_miles', 25))->exists();
        if (! $near) {
            return null;
        }

        $currency = $request->currency();
        $unlock = LeadUnlock::query()->firstOrCreate(
            ['quote_request_id' => $request->id, 'business_id' => $business->id],
            ['user_id' => $ownerId, 'price_cents' => $request->price()[$currency], 'currency' => $currency],
        );

        return $unlock->unlocked_at === null ? $unlock->id : null;
    }

    public function pendingUnlock(int $unlockId): ?array
    {
        $unlock = LeadUnlock::query()->with(['quoteRequest', 'business'])->find($unlockId);
        if ($unlock === null || $unlock->unlocked_at !== null) {
            return null;
        }

        return [
            'owner_id' => $unlock->user_id,
            'price_cents' => $unlock->price_cents,
            'currency' => $unlock->currency,
            'label' => __('Lead: :category in :business area', ['category' => $unlock->quoteRequest->category->label(), 'business' => $unlock->business->name]),
        ];
    }

    public function unlock(int $unlockId, string $paidWith): bool
    {
        return DB::transaction(function () use ($unlockId, $paidWith) {
            $unlock = LeadUnlock::query()->with(['quoteRequest.user', 'business'])->lockForUpdate()->find($unlockId);
            if ($unlock === null || $unlock->unlocked_at !== null) {
                return false;
            }

            $unlock->update(['unlocked_at' => now(), 'paid_with' => $paidWith]);
            $unlock->quoteRequest->user?->notify(new BusinessInterested($unlock->business));

            return true;
        });
    }
}
