<?php

namespace App\Modules\Hub\Console;

use App\Modules\Hub\Services\NewsFetcher;
use Illuminate\Console\Command;

class FetchNews extends Command
{
    protected $signature = 'news:fetch';

    protected $description = 'Fetch headlines from the configured news feeds';

    public function handle(NewsFetcher $fetcher): int
    {
        foreach ($fetcher->fetchAll() as $source => $result) {
            is_int($result)
                ? $this->components->twoColumnDetail($source, "{$result} stories")
                : $this->components->twoColumnDetail($source, "<fg=red>{$result}</>");
        }

        return self::SUCCESS;
    }
}
