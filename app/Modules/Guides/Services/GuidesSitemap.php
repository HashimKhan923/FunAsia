<?php

namespace App\Modules\Guides\Services;

use App\Modules\Guides\Support\Campuses;
use App\Support\Sitemap\SitemapSource;

class GuidesSitemap implements SitemapSource
{
    public function urls(): iterable
    {
        yield ['loc' => route('guides.settle-in', ['country' => 'ca'])];
        yield ['loc' => route('guides.students', ['country' => 'ca'])];
        foreach (array_keys(Campuses::ALL) as $campus) {
            yield ['loc' => route('guides.campus', $campus)];
        }
    }
}
