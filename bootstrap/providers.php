<?php

use App\Modules\Billing\BillingServiceProvider;
use App\Modules\Businesses\BusinessesServiceProvider;
use App\Modules\Community\CommunityServiceProvider;
use App\Modules\Geo\GeoServiceProvider;
use App\Modules\Guides\GuidesServiceProvider;
use App\Modules\Hub\HubServiceProvider;
use App\Modules\Legal\LegalServiceProvider;
use App\Modules\Listings\ListingsServiceProvider;
use App\Modules\Messaging\MessagingServiceProvider;
use App\Modules\Radio\RadioServiceProvider;
use App\Modules\Sponsors\SponsorsServiceProvider;
use App\Modules\Taxonomy\TaxonomyServiceProvider;
use App\Modules\Trust\TrustServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\FortifyServiceProvider;

return [
    BillingServiceProvider::class,
    BusinessesServiceProvider::class,
    CommunityServiceProvider::class,
    GeoServiceProvider::class,
    GuidesServiceProvider::class,
    HubServiceProvider::class,
    LegalServiceProvider::class,
    ListingsServiceProvider::class,
    MessagingServiceProvider::class,
    RadioServiceProvider::class,
    SponsorsServiceProvider::class,
    TaxonomyServiceProvider::class,
    TrustServiceProvider::class,
    AppServiceProvider::class,
    AdminPanelProvider::class,
    FortifyServiceProvider::class,
];
