<?php

namespace App\Modules\Geo;

use App\Modules\Geo\Console\ImportAirports;
use App\Modules\Geo\Console\ImportCities;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Geo\Services\EloquentGeoDirectory;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\ModuleServiceProvider;

class GeoServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GeoDirectory::class, EloquentGeoDirectory::class);
        // A fresh instance per lookup: it reads the current request's session and cookie,
        // so it can never carry one visitor's place into another request.
        $this->app->bind(VisitorLocation::class, SessionVisitorLocation::class);
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ImportCities::class, ImportAirports::class]);
        }
    }
}
