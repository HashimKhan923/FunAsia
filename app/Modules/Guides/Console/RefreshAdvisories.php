<?php

namespace App\Modules\Guides\Console;

use App\Modules\Guides\Services\TravelAdvisories;
use Illuminate\Console\Command;

class RefreshAdvisories extends Command
{
    protected $signature = 'guides:advisories';

    protected $description = 'Refresh the US and Canadian travel advisories for the five home countries';

    public function handle(TravelAdvisories $advisories): int
    {
        $result = $advisories->refresh();
        $this->info('US State Department: '.($result['us'] ? 'updated' : 'kept the last copy'));
        $this->info('Global Affairs Canada: '.($result['ca'] ? 'updated' : 'kept the last copy'));

        return self::SUCCESS;
    }
}
