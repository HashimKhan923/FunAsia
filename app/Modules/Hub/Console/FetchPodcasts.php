<?php

namespace App\Modules\Hub\Console;

use App\Modules\Hub\Services\PodcastFetcher;
use Illuminate\Console\Command;

class FetchPodcasts extends Command
{
    protected $signature = 'podcasts:fetch';

    protected $description = 'Refresh podcast episodes from the configured RSS feeds';

    public function handle(PodcastFetcher $fetcher): int
    {
        foreach ($fetcher->fetchAll() as $url => $result) {
            is_int($result)
                ? $this->line("{$result} episodes  {$url}")
                : $this->warn("failed: {$result}  {$url}");
        }

        return self::SUCCESS;
    }
}
