<?php

namespace App\Modules\Businesses\Services;

use App\Modules\Businesses\Contracts\BusinessDirectory;
use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Businesses\Data\BusinessSummary;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use Carbon\CarbonInterface;

class EloquentBusinessDirectory implements BusinessDirectory, BusinessPlans
{
    public function near(float $latitude, float $longitude, int $miles, array $categories = [], int $limit = 6): array
    {
        $query = Business::query()->visible()->nearby($latitude, $longitude, $miles)
            ->when($categories !== [], fn ($q) => $q->whereIn('category', array_map(fn (BusinessCategory $c) => $c->value, $categories)))
            ->orderByRaw('(plan = ? AND plan_until > ?) DESC', [BusinessPlans::PREMIUM, now()])
            ->orderBy('distance_miles')
            ->limit($limit);

        return $this->summaries($query->get()->all());
    }

    public function featured(?float $latitude, ?float $longitude, int $miles = 25, int $limit = 3): array
    {
        $query = Business::query()->visible()
            // Paid Premium first, then Pro, then verified, then the rest.
            ->orderByRaw('(plan = ? AND plan_until > ?) DESC', [BusinessPlans::PREMIUM, now()])
            ->orderByRaw('(plan = ? AND plan_until > ?) DESC', [BusinessPlans::PRO, now()])
            ->orderByRaw('verified_at IS NULL')
            ->limit($limit);

        if ($latitude !== null && $longitude !== null) {
            $query->nearby($latitude, $longitude, $miles)->orderBy('distance_miles');
        } else {
            $query->latest('id');
        }

        return $this->summaries($query->get()->all());
    }

    /**
     * @param  array<int, Business>  $businesses
     * @return list<BusinessSummary>
     */
    private function summaries(array $businesses): array
    {
        return array_values(array_map(function (Business $business) {
            $distance = $business->getAttribute('distance_miles');

            return new BusinessSummary(
                id: $business->id,
                name: $business->name,
                typeLabel: $business->typeLabel(),
                icon: $business->category->icon(),
                address: $business->address,
                url: $business->url(),
                isVerified: $business->isVerified(),
                distanceMiles: is_numeric($distance) ? (float) $distance : null,
                isFeatured: $business->isPremium(),
            );
        }, $businesses));
    }

    public function ownerOf(int $businessId): ?int
    {
        $owner = Business::query()->whereKey($businessId)->value('owner_id');

        return $owner === null ? null : (int) $owner;
    }

    public function nameOf(int $businessId): ?string
    {
        return Business::query()->whereKey($businessId)->value('name');
    }

    public function urlOf(int $businessId): ?string
    {
        return Business::query()->find($businessId)?->url();
    }

    public function currencyOf(int $businessId): string
    {
        return Business::query()->whereKey($businessId)->value('country_code') === 'CA' ? 'CAD' : 'USD';
    }

    public function metroOf(int $businessId): ?int
    {
        $metro = Business::query()->whereKey($businessId)->value('metro_id');

        return $metro === null ? null : (int) $metro;
    }

    public function search(string $term, int $limit = 20): array
    {
        $results = [];
        $businesses = Business::query()->visible()->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%')
            ->orderBy('name')->limit($limit)->get(['id', 'name', 'address']);
        foreach ($businesses as $business) {
            $results[$business->id] = $business->name.($business->address ? ' ('.mb_strimwidth($business->address, 0, 60, '…').')' : '');
        }

        return $results;
    }

    public function setPlan(int $businessId, string $plan, ?CarbonInterface $until): void
    {
        Business::query()->whereKey($businessId)->update([
            'plan' => $until === null ? BusinessPlans::FREE : $plan,
            'plan_until' => $until,
        ]);
    }
}
