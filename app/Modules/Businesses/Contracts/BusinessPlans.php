<?php

namespace App\Modules\Businesses\Contracts;

use Carbon\CarbonInterface;

/** Used by the Billing module: who owns a business, and switching its plan. */
interface BusinessPlans
{
    public const FREE = 'free';

    public const PRO = 'pro';

    public const PREMIUM = 'premium';

    /** Owner's user id, or null when the business does not exist or is unclaimed. */
    public function ownerOf(int $businessId): ?int;

    public function nameOf(int $businessId): ?string;

    public function urlOf(int $businessId): ?string;

    /** 'USD' or 'CAD', from the business's country. */
    public function currencyOf(int $businessId): string;

    /** The business's hub (metro) id, for local banners. */
    public function metroOf(int $businessId): ?int;

    /**
     * Visible businesses whose name matches, for admin pickers.
     *
     * @return array<int, string> id => "Name (address)"
     */
    public function search(string $term, int $limit = 20): array;

    /** Set a plan until a date (null = free). */
    public function setPlan(int $businessId, string $plan, ?CarbonInterface $until): void;
}
