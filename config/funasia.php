<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Launched metros
    |--------------------------------------------------------------------------
    |
    | URL slugs of metros whose public pages exist (/{metro}/...). Opening a new
    | metro is a deliberate step after its launch gate (master plan, section 13),
    | so it is listed here rather than looked up per request. Keeping the list
    | explicit also stops /{metro} routes from swallowing paths like /settings.
    |
    */

    /*
    | Interface languages for the US and Canada: English (default and fallback), French for
    | Quebec and Spanish for Hispanic communities. Translations live in lang/{code}.json
    | (`php artisan lang:missing` lists gaps).
    */
    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English'],
        'es' => ['name' => 'Spanish', 'native' => 'Español'],
        'fr' => ['name' => 'French', 'native' => 'Français'],
    ],

    /* Public contact details and links (from funasia.net). */
    'contact' => [
        'studio_phone' => '972-235-5555',
        'sales_phone' => '469-424-3188',
        'sales_email' => 'sales@funasia.net',
        'instagram' => 'https://www.instagram.com/funasia_radio/',
        'app_store' => 'https://apps.apple.com/us/app/bigfan-tv/id620324506',
        'google_play' => 'https://play.google.com/store/apps/details?id=mobapp.at.FunAsia&hl=en_US',
    ],

    'metros' => ['dallas'],

    'default_metro' => 'dallas',

    'listings' => [

        /*
        | New ads normally wait in "pending" for a moderator. Until the moderation
        | queue exists, local and pilot environments can auto-approve them.
        | Keep this false in production.
        */
        'auto_publish' => (bool) env('LISTINGS_AUTO_PUBLISH', false),

        // Posting limit per user per 24 hours (master plan, section 7: rate limits).
        'daily_limit' => (int) env('LISTINGS_DAILY_LIMIT', 10),

        'per_page' => 24,
        // Ads live or in review at once (earning strategy): free members and FunAsia Plus.
        'free_live_ads' => 5,
        'plus_live_ads' => 25,
        // Paid placements pinned above other ads on a results page, at most.
        'featured_per_page' => 3,
        // INFORM Consumers Act: new items sold in 12 months before seller verification.
        'high_volume_threshold' => 200,

        // Moderation target: reports and new ads reviewed within this many hours (master plan, section 9).
        'review_sla_hours' => 4,

        'photos' => [
            'max_count' => 10,
            'plus_max_count' => 20,
            'max_upload_kb' => 12 * 1024,
            'max_edge_px' => 1600,
            'thumb_edge_px' => 480,
            'disk' => 'public',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | News hub feeds (research doc, "News")
    |--------------------------------------------------------------------------
    |
    | Publisher RSS feeds, fetched every 15 minutes by `php artisan news:fetch`.
    | Only headline, short excerpt and link are shown; readers go to the publisher.
    | Check each publisher's feed terms before launch.
    |
    */

    'news' => [
        // Section => [[publisher, RSS feed], ...]. Sections are listed in NewsItem::CATEGORIES.
        'feeds' => [
            'top' => [['NPR', 'https://feeds.npr.org/1001/rss.xml'], ['CBC News', 'https://www.cbc.ca/webfeed/rss/rss-topstories']],
            'canada' => [['Global News', 'https://globalnews.ca/feed/'], ['CBC News', 'https://www.cbc.ca/webfeed/rss/rss-topstories']],
            'world' => [['NPR', 'https://feeds.npr.org/1004/rss.xml'], ['BBC News', 'https://feeds.bbci.co.uk/news/world/rss.xml']],
            'business' => [['NPR', 'https://feeds.npr.org/1006/rss.xml'], ['CBC News', 'https://www.cbc.ca/webfeed/rss/rss-business']],
            'technology' => [['NPR', 'https://feeds.npr.org/1019/rss.xml'], ['CBC News', 'https://www.cbc.ca/webfeed/rss/rss-technology']],
            'health' => [['NPR', 'https://feeds.npr.org/1128/rss.xml'], ['CBC News', 'https://www.cbc.ca/webfeed/rss/rss-health']],
            'sports' => [['ESPN', 'https://www.espn.com/espn/rss/news'], ['CBC Sports', 'https://www.cbc.ca/webfeed/rss/rss-sports']],
            'entertainment' => [['NPR', 'https://feeds.npr.org/1008/rss.xml'], ['CBC News', 'https://www.cbc.ca/webfeed/rss/rss-arts']],
        ],
        'keep_days' => 14,
    ],

    /*
    | FunAsia Radio: only FunAsia's own stations. Each entry needs an https stream (browsers
    | block plain-http audio on an https site). Until the stream links are added, /radio shows
    | "coming soon".
    |   ['name' => 'FunAsia Radio', 'stream' => 'https://…', 'logo' => null, 'genre' => 'Hits', 'description' => '…']
    */
    'radio' => [
        'stations' => [],
    ],

    /*
    | Podcasts: public RSS feeds, fetched hourly (`podcasts:fetch`). Episodes play in the
    | site-wide player straight from the publisher, with credit and a link back.
    */
    'podcasts' => [
        'keep_episodes' => 30,
        'groups' => [
            'news' => ['label' => 'News', 'feeds' => [
                'https://feeds.npr.org/510318/podcast.xml',              // NPR: Up First
                'https://www.cbc.ca/podcasting/includes/frontburner.xml', // CBC: Front Burner
            ]],
            'money' => ['label' => 'Money & business', 'feeds' => [
                'https://feeds.npr.org/510289/podcast.xml',              // NPR: Planet Money
            ]],
            'ideas' => ['label' => 'Science & ideas', 'feeds' => [
                'https://feeds.npr.org/510351/podcast.xml',              // NPR: Short Wave
                'https://feeds.npr.org/510298/podcast.xml',              // NPR
            ]],
            'culture' => ['label' => 'Culture', 'feeds' => [
                'https://feeds.npr.org/510282/podcast.xml',              // NPR: Pop Culture Happy Hour
            ]],
        ],
    ],

    /*
    | Paid plans and promotions (master plan, section 10). Stripe Checkout takes the
    | payment; FunAsia never holds funds. Prices are in cents, per currency. Without a
    | Stripe key, local and test environments use a built-in test checkout instead.
    */
    'billing' => [
        'stripe' => [
            'secret' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            // Turn on once Stripe Tax is set up for US states and Canadian GST/HST.
            'automatic_tax' => (bool) env('STRIPE_AUTOMATIC_TAX', false),
        ],
        'boosts' => [
            'bump' => ['label' => 'Bump to top', 'days' => 0, 'price' => ['USD' => 199, 'CAD' => 249]],
            'highlight' => ['label' => 'Highlight for 7 days', 'days' => 7, 'price' => ['USD' => 299, 'CAD' => 399]],
            'feature' => ['label' => 'Featured for 7 days', 'days' => 7, 'price' => ['USD' => 799, 'CAD' => 999]],
        ],
        'plans' => [
            'pro' => ['label' => 'Pro', 'price' => ['USD' => 1900, 'CAD' => 2500]],
            'premium' => ['label' => 'Premium', 'price' => ['USD' => 4900, 'CAD' => 6500]],
        ],
        // Boost Packs: credits at about 30% off, used on any ad within `credit_months`.
        'packs' => [
            'bump_pack' => ['label' => '5 bumps', 'product' => 'bump', 'quantity' => 5, 'price' => ['USD' => 699, 'CAD' => 899]],
            'feature_pack' => ['label' => '3 Featured weeks', 'product' => 'feature', 'quantity' => 3, 'price' => ['USD' => 1999, 'CAD' => 2499]],
        ],
        'credit_months' => 12,
        // FunAsia Plus for frequent sellers: 25 live ads, 20 photos, ads last twice as long and
        // renew themselves, every ad highlighted, 3 bumps a month, hourly alerts, a Plus badge.
        'plus' => [
            'plus_monthly' => ['label' => 'FunAsia Plus, monthly', 'interval' => 'month', 'price' => ['USD' => 499, 'CAD' => 649]],
            'plus_yearly' => ['label' => 'FunAsia Plus, yearly', 'interval' => 'year', 'price' => ['USD' => 4900, 'CAD' => 6400]],
        ],
        'plus_monthly_bumps' => 3,
        // Professional posting fees (earning strategy, step 3). Individuals stay free:
        // each category has a free allowance; posts beyond it need a posting credit.
        //   window 'month' = free posts per calendar month · 'live' = free ads live at once · 'days' = free posts per `days`.
        'posting' => [
            'job_post' => ['label' => 'Job post, 30 days', 'paths' => ['jobs'], 'free' => 1, 'window' => 'month', 'price' => ['USD' => 999, 'CAD' => 1299]],
            'rental_post' => ['label' => 'Rental listing, 30 days', 'paths' => ['housing/apartments'], 'free' => 2, 'window' => 'live', 'price' => ['USD' => 499, 'CAD' => 649]],
            'vehicle_post' => ['label' => 'Vehicle listing, 30 days', 'paths' => ['for-sale/vehicles'], 'free' => 2, 'window' => 'days', 'days' => 30, 'price' => ['USD' => 499, 'CAD' => 649]],
        ],
        // Request-a-quote leads: price per unlocked lead (cents) by directory category; only
        // these categories take requests. At most `max_businesses` per request, verified only.
        'leads' => [
            'max_businesses' => 3,
            'radius_miles' => 25,
            'open_days' => 7,
            'price' => [
                'legal' => ['USD' => 1500, 'CAD' => 1900],
                'real_estate' => ['USD' => 1500, 'CAD' => 1900],
                'tax' => ['USD' => 1000, 'CAD' => 1300],
                'catering' => ['USD' => 800, 'CAD' => 1000],
                'events' => ['USD' => 800, 'CAD' => 1000],
                'travel' => ['USD' => 500, 'CAD' => 650],
                'education' => ['USD' => 500, 'CAD' => 650],
                'beauty' => ['USD' => 400, 'CAD' => 500],
                'other' => ['USD' => 300, 'CAD' => 400],
            ],
        ],
        // Voice ads on FunAsia Radio: price per week (cents). Staff approve the recording before
        // the customer pays. `studio_fee`: FunAsia writes and records the voice.
        'radio' => [
            'packages' => [
                'starter' => ['label' => 'Starter', 'spots' => 10, 'price' => ['USD' => 14900, 'CAD' => 19900]],
                'standard' => ['label' => 'Standard', 'spots' => 25, 'price' => ['USD' => 29900, 'CAD' => 39900]],
                'premium' => ['label' => 'Premium', 'spots' => 50, 'price' => ['USD' => 49900, 'CAD' => 66900]],
            ],
            'studio_fee' => ['USD' => 9900, 'CAD' => 12900],
            'max_upload_kb' => 10 * 1024,
        ],
        // Event ticketing (Stripe Connect): the buyer pays a service fee per paid ticket;
        // the ticket price goes straight to the organiser. Free tickets cost nothing.
        'tickets' => [
            'fee_percent' => 4,
            'fee_fixed' => ['USD' => 79, 'CAD' => 99],
            'max_per_order' => 10,
        ],
        // Featured costs more on job ads (employers compare it with job boards).
        'featured_job_price' => ['USD' => 1999, 'CAD' => 2499],
        // Monthly packs for professionals: credits each month plus a company or dealer page.
        'pro' => [
            'recruiter' => ['label' => 'Recruiter pack', 'interval' => 'month', 'price' => ['USD' => 4900, 'CAD' => 6400], 'credits' => ['job_post' => 10, 'feature' => 2], 'page' => 'Company page'],
            'landlord' => ['label' => 'Landlord pack', 'interval' => 'month', 'price' => ['USD' => 2900, 'CAD' => 3800], 'credits' => ['rental_post' => 10, 'highlight' => 2], 'page' => 'Landlord page'],
            'dealer' => ['label' => 'Dealer pack', 'interval' => 'month', 'price' => ['USD' => 9900, 'CAD' => 12900], 'credits' => ['vehicle_post' => 50, 'bump' => 20], 'page' => 'Dealer page'],
        ],
        // Half price for students whose account email is at a school: .edu, or these Canadian domains.
        'student_discount_percent' => 50,
        'student_domains' => ['.edu', 'utoronto.ca', 'yorku.ca', 'torontomu.ca', 'uwaterloo.ca', 'ubc.ca', 'sfu.ca', 'mcgill.ca', 'concordia.ca', 'ualberta.ca', 'ucalgary.ca', 'sheridancollege.ca', 'senecapolytechnic.ca', 'humber.ca', 'georgebrown.ca'],
        // Free Featured week for each newly verified member; and for a Featured week with
        // fewer than `guarantee_min_messages` new chats.
        'welcome_feature_days' => 90,
        // Launch offer: the first posters in each hub get free bumps and a free month of Plus
        // when their first ad goes live. Set LAUNCH_OFFER=false to end it.
        'launch_offer' => [
            'enabled' => (bool) env('LAUNCH_OFFER', true),
            'per_metro' => 1000,
            'bumps' => 3,
            'plus_days' => 30,
        ],
        'guarantee_min_messages' => 3,
    ],

    /*
    | Legal and privacy. Placeholders until the company details are final: a lawyer
    | should review the policy texts in app/Modules/Legal/content before launch.
    */
    'legal' => [
        'operator' => env('LEGAL_OPERATOR', 'FunAsia.net'),
        'email' => env('LEGAL_EMAIL', 'legal@funasia.net'),
        'privacy_email' => env('PRIVACY_EMAIL', 'privacy@funasia.net'),
        // Quebec Law 25: the person in charge of protecting personal information, by title.
        'privacy_officer' => env('PRIVACY_OFFICER', 'Privacy Officer'),
        // DMCA designated agent (also registered with the US Copyright Office).
        'dmca_agent' => env('DMCA_AGENT', 'Copyright Agent, FunAsia.net'),
        'dmca_address' => env('DMCA_ADDRESS', 'Mailing address to be confirmed'),
        'effective' => env('LEGAL_EFFECTIVE_DATE', '2026-12-01'),
    ],

    /*
    | Sponsorships, ad slots and partner (affiliate) links, managed in /admin → Placements.
    | Every placement is labelled. Rules for what may be advertised are in the admin form.
    */
    /*
    | Holiday calendar: US and Canadian national public holidays (holidays:import, Nager.Date).
    | The site has no religious content, so religious holidays are left out; remove a name
    | here to show it as a day off.
    */
    'holidays' => [
        'exclude' => ['Good Friday', 'Easter Sunday', 'Easter Monday', 'Christmas Eve', 'Christmas Day', "St. Stephen's Day"],
        'rename' => ['US' => ['Labour Day' => 'Labor Day', 'Juneteenth National Independence Day' => 'Juneteenth']],
    ],

    'photos' => [
        // Hub banners in public/images/photos/hub-{slug}.webp (and -sm for tiles). Free Unsplash
        // licence (commercial use, no attribution needed); sources in public/images/photos/CREDITS.md.
        'hubs' => ['new-york', 'toronto', 'chicago', 'bay-area', 'seattle', 'dallas', 'vancouver', 'washington-dc', 'atlanta', 'boston', 'austin', 'los-angeles'],
        // For visitors with no location and hubs without their own photo: people, not a city.
        'default' => 'community',
    ],

    'sponsors' => [
        'slots' => [
            // Home page image ads: upload banners in /admin → Placements. Several in one slot rotate.
            'home_banner' => ['label' => 'Home page: top banner (wide image, 1800×300)', 'max' => 5],
            'home_middle' => ['label' => 'Home page: middle ads (side by side, 1200×600)', 'max' => 3],
            'home_bottom' => ['label' => 'Home page: bottom banner (wide image, 1800×300)', 'max' => 5],
            'browse_inline' => ['label' => 'Browse results (one card above the ads)', 'max' => 1],
            'news_inline' => ['label' => 'News page', 'max' => 1],
            'festivals' => ['label' => 'Holiday calendar: “presented by”', 'max' => 1],
            'students' => ['label' => 'Students hub', 'max' => 1],
            'money_partners' => ['label' => 'Money page: partner links (money transfer)', 'max' => 4],
            'travel_partners' => ['label' => 'Travel page: partner links (flights)', 'max' => 4],
        ],
    ],

    /*
    | Local directory. Places are seeded from OpenStreetMap through the free Overpass
    | API (ODbL, credit shown on the pages). Public servers are often busy, so the
    | importer tries each in turn.
    */
    'businesses' => [
        'overpass_endpoints' => array_filter(explode(',', (string) env('OVERPASS_ENDPOINTS',
            'https://overpass-api.de/api/interpreter,https://overpass.private.coffee/api/interpreter,https://overpass.kumi.systems/api/interpreter'))),

        // Overture Maps places (CDLA Permissive 2.0 / Apache 2.0, no share-alike), read with the
        // free DuckDB tool: businesses:import-overture. Release "latest" asks Overture's catalog.
        'overture' => [
            'duckdb' => env('DUCKDB_BINARY', 'duckdb'),
            'release' => env('OVERTURE_RELEASE', 'latest'),
            'min_confidence' => 0.5,
            // Seconds DuckDB may spend reading Overture's files (slow on a home connection).
            'timeout' => (int) env('OVERTURE_TIMEOUT', 14400),
        ],
    ],

];
