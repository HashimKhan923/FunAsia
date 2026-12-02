<?php

namespace App\Modules\Hub;

use App\Modules\Hub\Console\FetchNews;
use App\Modules\Hub\Console\FetchPodcasts;
use App\Modules\Hub\Console\WarmHub;
use App\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Blade;

/**
 * Everyday tools (research doc, phase 4): news, FunAsia Radio, money, weather, podcasts.
 */
class HubServiceProvider extends ModuleServiceProvider
{
    protected function bootModule(): void
    {
        // <x-hub::today /> and friends, for other pages to embed.
        Blade::anonymousComponentPath($this->modulePath('resources/views/components'), 'hub');

        if ($this->app->runningInConsole()) {
            $this->commands([FetchNews::class, FetchPodcasts::class, WarmHub::class]);
        }
    }
}
