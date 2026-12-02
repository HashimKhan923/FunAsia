<?php

namespace App\Modules\Businesses\Services;

use App\Modules\Businesses\Models\Business;
use App\Support\Sitemap\SitemapSource;

class BusinessesSitemap implements SitemapSource
{
    public function urls(): iterable
    {
        foreach (Business::query()->visible()->orderBy('id')->cursor() as $business) {
            yield ['loc' => $business->url(), 'lastmod' => $business->updated_at?->toAtomString()];
        }
    }
}
