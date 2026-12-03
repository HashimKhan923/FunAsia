<?php

namespace App\Support\Settings;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Settings a super admin can change in /admin → Site settings, without a code change.
 * Each one overrides a value in config/funasia.php. Only the keys listed here can be
 * changed; anything not saved keeps its config default.
 */
final class SiteSettings
{
    public const CACHE_KEY = 'site-settings';

    /**
     * config path => [group, label, type (int | bool | money), help]
     * Money is stored in cents and edited in dollars.
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public const DEFINITIONS = [
        // Free limits
        'funasia.listings.free_live_ads' => ['Limits', 'Free live ads per member', 'int', 'How many ads a member without Plus may have live or in review.'],
        'funasia.listings.plus_live_ads' => ['Limits', 'Live ads with Plus', 'int', ''],
        'funasia.listings.photos.max_count' => ['Limits', 'Photos per ad (free)', 'int', ''],
        'funasia.listings.photos.plus_max_count' => ['Limits', 'Photos per ad (Plus)', 'int', ''],
        'funasia.billing.leads.max_businesses' => ['Limits', 'Businesses per quote request', 'int', 'How many businesses may unlock one customer request.'],

        // Offers
        'funasia.billing.launch_offer.enabled' => ['Offers', 'Launch offer on', 'bool', 'Free bumps and Plus for the first posters in each hub.'],
        'funasia.billing.launch_offer.per_metro' => ['Offers', 'Launch offer: places per hub', 'int', ''],
        'funasia.billing.launch_offer.bumps' => ['Offers', 'Launch offer: free bumps', 'int', ''],
        'funasia.billing.launch_offer.plus_days' => ['Offers', 'Launch offer: days of Plus', 'int', ''],
        'funasia.billing.welcome_feature_days' => ['Offers', 'Welcome Featured week: days to use it', 'int', ''],
        'funasia.billing.guarantee_min_messages' => ['Offers', 'Results guarantee: messages a Featured ad must get', 'int', 'Fewer messages in 7 days earns a free Featured week.'],
        'funasia.billing.plus_monthly_bumps' => ['Offers', 'Plus: free bumps a month', 'int', ''],
        'funasia.billing.student_discount_percent' => ['Offers', 'Student discount on Plus (%)', 'int', ''],

        // Prices (USD and CAD)
        'funasia.billing.boosts.bump.price.USD' => ['Prices', 'Bump (US$)', 'money', ''],
        'funasia.billing.boosts.bump.price.CAD' => ['Prices', 'Bump (CA$)', 'money', ''],
        'funasia.billing.boosts.highlight.price.USD' => ['Prices', 'Highlight (US$)', 'money', ''],
        'funasia.billing.boosts.highlight.price.CAD' => ['Prices', 'Highlight (CA$)', 'money', ''],
        'funasia.billing.boosts.feature.price.USD' => ['Prices', 'Featured week (US$)', 'money', ''],
        'funasia.billing.boosts.feature.price.CAD' => ['Prices', 'Featured week (CA$)', 'money', ''],
        'funasia.billing.featured_job_price.USD' => ['Prices', 'Featured week on a job ad (US$)', 'money', ''],
        'funasia.billing.featured_job_price.CAD' => ['Prices', 'Featured week on a job ad (CA$)', 'money', ''],
        'funasia.billing.plus.plus_monthly.price.USD' => ['Prices', 'Plus monthly (US$)', 'money', 'New subscriptions only; existing ones keep their price.'],
        'funasia.billing.plus.plus_monthly.price.CAD' => ['Prices', 'Plus monthly (CA$)', 'money', ''],
        'funasia.billing.plus.plus_yearly.price.USD' => ['Prices', 'Plus yearly (US$)', 'money', ''],
        'funasia.billing.plus.plus_yearly.price.CAD' => ['Prices', 'Plus yearly (CA$)', 'money', ''],
        'funasia.billing.packs.bump_pack.price.USD' => ['Prices', 'Bump pack (US$)', 'money', ''],
        'funasia.billing.packs.bump_pack.price.CAD' => ['Prices', 'Bump pack (CA$)', 'money', ''],
        'funasia.billing.packs.feature_pack.price.USD' => ['Prices', 'Featured pack (US$)', 'money', ''],
        'funasia.billing.packs.feature_pack.price.CAD' => ['Prices', 'Featured pack (CA$)', 'money', ''],

        // Voice ads on FunAsia Radio
        'funasia.billing.radio.packages.starter.price.USD' => ['Radio ads', 'Starter, per week (US$)', 'money', ''],
        'funasia.billing.radio.packages.starter.price.CAD' => ['Radio ads', 'Starter, per week (CA$)', 'money', ''],
        'funasia.billing.radio.packages.starter.spots' => ['Radio ads', 'Starter: spots per week', 'int', ''],
        'funasia.billing.radio.packages.standard.price.USD' => ['Radio ads', 'Standard, per week (US$)', 'money', ''],
        'funasia.billing.radio.packages.standard.price.CAD' => ['Radio ads', 'Standard, per week (CA$)', 'money', ''],
        'funasia.billing.radio.packages.standard.spots' => ['Radio ads', 'Standard: spots per week', 'int', ''],
        'funasia.billing.radio.packages.premium.price.USD' => ['Radio ads', 'Premium, per week (US$)', 'money', ''],
        'funasia.billing.radio.packages.premium.price.CAD' => ['Radio ads', 'Premium, per week (CA$)', 'money', ''],
        'funasia.billing.radio.packages.premium.spots' => ['Radio ads', 'Premium: spots per week', 'int', ''],
        'funasia.billing.radio.studio_fee.USD' => ['Radio ads', 'We record the voice (US$)', 'money', ''],
        'funasia.billing.radio.studio_fee.CAD' => ['Radio ads', 'We record the voice (CA$)', 'money', ''],

        // Tickets
        'funasia.billing.tickets.fee_percent' => ['Tickets', 'Ticket service fee (%)', 'int', ''],
        'funasia.billing.tickets.fee_fixed.USD' => ['Tickets', 'Ticket fee per ticket (US$)', 'money', ''],
        'funasia.billing.tickets.fee_fixed.CAD' => ['Tickets', 'Ticket fee per ticket (CA$)', 'money', ''],
        'funasia.billing.tickets.max_per_order' => ['Tickets', 'Most tickets in one order', 'int', ''],
    ];

    /** Put saved values over the config defaults (called at boot). */
    public static function apply(): void
    {
        foreach (self::overrides() as $key => $value) {
            if (isset(self::DEFINITIONS[$key])) {
                config([$key => $value]);
            }
        }
    }

    /** @return array<string, int|bool> */
    public static function overrides(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('site_settings')) {
                    return [];
                }
                $out = [];
                foreach (DB::table('site_settings')->get(['key', 'value']) as $row) {
                    $out[(string) $row->key] = json_decode((string) $row->value, true);
                }

                return $out;
            });
        } catch (Throwable) {
            return []; // database not reachable yet (install, tests): defaults apply
        }
    }

    /** The config default, before any override (read from the file, not the live config). */
    public static function default(string $key): mixed
    {
        static $file = null;
        $file ??= require config_path('funasia.php');

        return data_get(['funasia' => $file], $key);
    }

    /**
     * Save values; a value equal to the default removes its override.
     *
     * @param  array<string, int|bool>  $values
     * @return list<string> the keys that changed
     */
    public static function save(array $values, ?int $userId): array
    {
        $changed = [];
        foreach ($values as $key => $value) {
            if (! isset(self::DEFINITIONS[$key])) {
                continue;
            }
            $value = self::DEFINITIONS[$key][2] === 'bool' ? (bool) $value : (int) $value;
            if ($value === config($key)) {
                continue;
            }
            $changed[] = $key;
            if ($value === self::default($key)) {
                DB::table('site_settings')->where('key', $key)->delete();
            } else {
                DB::table('site_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_by' => $userId, 'updated_at' => now(), 'created_at' => now()]);
            }
            config([$key => $value]);
        }
        Cache::forget(self::CACHE_KEY);

        return $changed;
    }
}
