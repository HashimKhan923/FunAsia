<?php

namespace App\Modules\Guides;

use App\Modules\Guides\Console\RefreshAdvisories;
use App\Modules\Guides\Services\GuidesSitemap;
use App\Modules\ModuleServiceProvider;
use App\Support\Sitemap\SitemapSource;

/** Settle-in, students and travel guides (research doc, phase 6). */
class GuidesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([GuidesSitemap::class], SitemapSource::TAG);
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([RefreshAdvisories::class]);
        }
    }
}
