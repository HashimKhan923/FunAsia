<?php

namespace App\Modules\Sponsors;

use App\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Blade;

/** Sponsorships, ad slots and partner links (earning strategy, step 4). */
class SponsorsServiceProvider extends ModuleServiceProvider
{
    protected function bootModule(): void
    {
        // <x-sponsors::slot name="home_banner" /> for any page.
        Blade::anonymousComponentPath($this->modulePath('resources/views/components'), 'sponsors');
    }
}
