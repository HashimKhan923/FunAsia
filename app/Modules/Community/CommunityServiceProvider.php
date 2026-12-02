<?php

namespace App\Modules\Community;

use App\Modules\Community\Console\ImportHolidays;
use App\Modules\Community\Contracts\Tickets;
use App\Modules\Community\Livewire\EventRsvp;
use App\Modules\Community\Services\CommunityPersonalData;
use App\Modules\Community\Services\CommunitySitemap;
use App\Modules\Community\Services\TicketService;
use App\Modules\ModuleServiceProvider;
use App\Support\Privacy\PersonalData;
use App\Support\Sitemap\SitemapSource;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

/**
 * Community & business (research doc, phase 5): event RSVPs, the festival calendar
 * and "Ask the community" Q&A.
 */
class CommunityServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([CommunityPersonalData::class], PersonalData::TAG);
        $this->app->tag([CommunitySitemap::class], SitemapSource::TAG);
        $this->app->bind(Tickets::class, TicketService::class);
    }

    protected function bootModule(): void
    {
        // For other modules' pages: <livewire:community.event-rsvp /> and <x-community::festive-banner />.
        Livewire::component('community.event-rsvp', EventRsvp::class);
        Blade::anonymousComponentPath($this->modulePath('resources/views/components'), 'community');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportHolidays::class]);
        }
    }
}
