<?php

namespace App\Modules\Radio;

use App\Modules\ModuleServiceProvider;
use App\Modules\Radio\Contracts\RadioAds;
use App\Modules\Radio\Contracts\Stations;
use App\Modules\Radio\Services\RadioDesk;
use App\Modules\Radio\Services\RadioPersonalData;
use App\Support\Privacy\PersonalData;

/** FunAsia's own stations, the show schedule, and voice ads that members book. */
class RadioServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([RadioPersonalData::class], PersonalData::TAG);
        $this->app->bind(Stations::class, RadioDesk::class);
        $this->app->bind(RadioAds::class, RadioDesk::class);
    }
}
