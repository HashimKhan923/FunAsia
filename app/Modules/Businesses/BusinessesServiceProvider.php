<?php

namespace App\Modules\Businesses;

use App\Modules\Businesses\Console\ImportOsmBusinesses;
use App\Modules\Businesses\Console\ImportOvertureBusinesses;
use App\Modules\Businesses\Contracts\BusinessDirectory;
use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Businesses\Contracts\Leads;
use App\Modules\Businesses\Services\BusinessesPersonalData;
use App\Modules\Businesses\Services\BusinessesSitemap;
use App\Modules\Businesses\Services\EloquentBusinessDirectory;
use App\Modules\Businesses\Services\LeadService;
use App\Modules\ModuleServiceProvider;
use App\Support\Privacy\PersonalData;
use App\Support\Sitemap\SitemapSource;

class BusinessesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([BusinessesPersonalData::class], PersonalData::TAG);
        $this->app->tag([BusinessesSitemap::class], SitemapSource::TAG);
        $this->app->bind(BusinessDirectory::class, EloquentBusinessDirectory::class);
        $this->app->bind(BusinessPlans::class, EloquentBusinessDirectory::class);
        $this->app->bind(Leads::class, LeadService::class);
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ImportOsmBusinesses::class, ImportOvertureBusinesses::class]);
        }
    }
}
