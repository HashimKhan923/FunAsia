<?php

namespace App\Modules\Listings\Console;

use App\Modules\Listings\Actions\MatchSavedSearch;
use App\Modules\Listings\Models\SavedSearch;
use App\Modules\Listings\Notifications\NewListingsAlert;
use Illuminate\Console\Command;

/** One email per saved search with new ads since the last check: daily for everyone, hourly for Plus. */
class SendAlerts extends Command
{
    protected $signature = 'alerts:send {--plus : Only FunAsia Plus members (run hourly; everyone else daily)}';

    protected $description = 'Email members the new ads matching their saved searches';

    public function handle(MatchSavedSearch $match): int
    {
        $sent = 0;

        $query = SavedSearch::query()->whereNull('paused_at')->with('user');
        if ($this->option('plus')) {
            $query->whereHas('user', fn ($u) => $u->where('plus_until', '>', now()));
        }

        $query->chunkById(200, function ($searches) use ($match, &$sent) {
            foreach ($searches as $search) {
                $checkedAt = now();
                $listings = $match->newSince($search);

                if ($listings->isNotEmpty() && $search->user?->hasVerifiedEmail()) {
                    $search->user->notify(new NewListingsAlert($search, $listings));
                    $search->last_sent_at = $checkedAt;
                    $sent++;
                }
                $search->checked_until = $checkedAt;
                $search->save();
            }
        });

        $this->info("{$sent} alert emails queued.");

        return self::SUCCESS;
    }
}
