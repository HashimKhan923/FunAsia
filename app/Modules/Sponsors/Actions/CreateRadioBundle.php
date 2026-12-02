<?php

namespace App\Modules\Sponsors\Actions;

use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Sponsors\Models\Placement;
use InvalidArgumentException;

/**
 * Radio + digital bundle (earning strategy, "Other revenue streams"): sold by the radio
 * sales team and invoiced offline. One click gives the advertiser's business the
 * Premium plan, a home page banner in its hub, and a QR code (on the placement) to
 * read out or print, which counts scans through /go/{placement}.
 */
class CreateRadioBundle
{
    public function __construct(private readonly BusinessPlans $businesses) {}

    public function handle(int $businessId, int $months, string $headline, ?string $body = null, ?string $imagePath = null): Placement
    {
        $name = $this->businesses->nameOf($businessId);
        $url = $this->businesses->urlOf($businessId);
        if ($name === null || $url === null) {
            throw new InvalidArgumentException("Business [{$businessId}] not found.");
        }

        $until = now()->addMonths($months);
        $this->businesses->setPlan($businessId, BusinessPlans::PREMIUM, $until);
        $metro = $this->businesses->metroOf($businessId);

        return Placement::query()->create([
            'slot' => 'home_banner',
            'kind' => 'sponsor',
            'advertiser' => mb_substr($name, 0, 120),
            'headline' => $headline,
            'body' => $body,
            'image_path' => $imagePath,
            'cta_label' => __('Visit'),
            'url' => $url,
            'metro_ids' => $metro !== null ? [$metro] : null,
            'starts_on' => now()->toDateString(),
            'ends_on' => $until->toDateString(),
            'weight' => 1,
            'is_active' => true,
        ]);
    }
}
