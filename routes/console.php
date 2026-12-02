<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled jobs. Run `php artisan schedule:work` locally, or a cron entry calling
| `php artisan schedule:run` every minute in production.
*/

// News hub headlines (research doc: "pulls ... every 15 minutes").
Schedule::command('news:fetch')->everyFifteenMinutes()->withoutOverlapping();

// Exchange rates, gold and the radio list, refreshed before their caches expire.
Schedule::command('hub:warm')->everyThirtyMinutes()->withoutOverlapping();

// New podcast episodes (feeds publish at most a few times a day).
Schedule::command('podcasts:fetch')->hourly()->withoutOverlapping();

// INFORM Consumers Act: flag members selling 200+ new items a year for verification.
Schedule::command('sellers:check-volume')->dailyAt('03:30');

// Saved-search alerts (job alerts and more): one daily digest, mid-morning Eastern.
Schedule::command('alerts:send')->dailyAt('14:00')->withoutOverlapping();

// Ads past their end date expire (FunAsia Plus members' ads renew themselves).
Schedule::command('listings:expire')->hourly()->withoutOverlapping();

// Plus members get alerts within the hour; everyone else gets the daily digest.
Schedule::command('alerts:send --plus')->hourly()->withoutOverlapping();

// Featured results guarantee: fewer than 3 messages in 7 days earns a free week.
Schedule::command('billing:featured-guarantee')->dailyAt('15:00');

// FunAsia Plus: this month's free bumps for every member.
Schedule::command('billing:plus-bumps')->dailyAt('06:00');

// Holiday calendar: US and Canadian public holidays for this year and the next two (Nager.Date).
Schedule::command('holidays:import')->monthlyOn(1, '04:00');

// Travel page: official advisories for every country (both governments are slow, so never during a page view).
Schedule::command('guides:advisories')->everySixHours()->withoutOverlapping();

// Airports with scheduled flights (OurAirports, public domain).
Schedule::command('geo:import-airports')->monthlyOn(2, '04:30');

// Directory: local businesses from OpenStreetMap, one hub per night so every hub is refreshed
// each month without loading the volunteer-run Overpass servers (claimed places are never touched).
Schedule::command('businesses:import-osm --rotate')->dailyAt('02:30')->withoutOverlapping(180)->runInBackground();

// Directory: local businesses from Overture Maps (one pass for all hubs; needs the DuckDB tool, see docs/DEPLOY.md).
Schedule::command('businesses:import-overture')->monthlyOn(3, '03:00')->withoutOverlapping(240)->runInBackground();
