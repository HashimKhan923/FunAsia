<?php

namespace App\Modules\Hub\Console;

use App\Modules\Hub\Services\Rates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Refreshes shared data in the background, so no visitor waits for a slow third-party API.
 */
class WarmHub extends Command
{
    protected $signature = 'hub:warm';

    protected $description = 'Refresh cached exchange rates and gold prices';

    public function handle(Rates $rates): int
    {
        Cache::forget('hub.rates.usd');
        Cache::forget('hub.rates.cad');

        $this->components->twoColumnDetail('Rates (USD)', $rates->for('USD') ? 'ok' : '<fg=red>failed</>');
        $this->components->twoColumnDetail('Rates (CAD)', $rates->for('CAD') ? 'ok' : '<fg=red>failed</>');

        return self::SUCCESS;
    }
}
