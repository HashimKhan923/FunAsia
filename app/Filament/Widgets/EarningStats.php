<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * What to track from day one (earning strategy): share of posters who pay, revenue per
 * paying poster, Plus cancellations, messages per boosted ad versus free ads, and free
 * posters who stopped posting. App-level because it reads across modules, like the sitemap.
 */
class EarningStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Earnings, last 30 days';

    /** Money figures are for admins and super admins, not moderators. */
    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdminOrAbove();
    }

    protected function getStats(): array
    {
        $n = self::numbers();
        $money = fn (array $byCurrency) => $byCurrency === []
            ? '$0'
            : implode(' + ', array_map(fn ($cents, $currency) => Number::currency($cents / 100, in: $currency), $byCurrency, array_keys($byCurrency)));

        return [
            Stat::make(__('Revenue'), $money($n['revenue']))
                ->description(__('Ticket sales count only the service fee')),
            Stat::make(__('Posters who pay'), $n['posters'] > 0 ? round($n['payers'] / $n['posters'] * 100, 1).'%' : '—')
                ->description(__(':payers of :posters people who posted', ['payers' => $n['payers'], 'posters' => $n['posters']])),
            Stat::make(__('Revenue per paying member'), $n['payers'] > 0 ? $money(array_map(fn ($c) => intdiv($c, $n['payers']), $n['revenue'])) : '—'),
            Stat::make(__('Plus cancellations'), $n['plus_cancellations'])
                ->description(__(':count active Plus members', ['count' => $n['plus_active']]))
                ->color($n['plus_cancellations'] > max(1, $n['plus_active'] / 10) ? 'danger' : 'gray'),
            Stat::make(__('Messages per Featured ad'), $n['messages_featured'])
                ->description(__('vs :free per free ad', ['free' => $n['messages_free']])),
            Stat::make(__('Free posters who left'), $n['lapsed'])
                ->description(__('Posted 1–3 months ago, nothing since, never paid'))
                ->color($n['lapsed'] > 0 ? 'warning' : 'gray'),
        ];
    }

    /**
     * @return array{revenue: array<string, int>, payers: int, posters: int, plus_cancellations: int, plus_active: int, messages_featured: float, messages_free: float, lapsed: int}
     */
    public static function numbers(): array
    {
        $since = now()->subDays(30);

        $revenue = [];
        $rows = DB::table('purchases')->where('status', 'paid')->where('paid_at', '>=', $since)->where('kind', '!=', 'ticket')
            ->selectRaw('currency, SUM(amount_cents) AS cents')->groupBy('currency')->get();
        foreach ($rows as $row) {
            $revenue[(string) $row->currency] = (int) $row->cents;
        }
        $fees = DB::table('ticket_orders')->where('status', 'paid')->where('paid_at', '>=', $since)
            ->selectRaw('currency, SUM(fee_cents) AS cents')->groupBy('currency')->get();
        foreach ($fees as $row) {
            $revenue[(string) $row->currency] = ($revenue[(string) $row->currency] ?? 0) + (int) $row->cents;
        }

        $payers = DB::table('purchases')->where('status', 'paid')->where('paid_at', '>=', $since)->where('kind', '!=', 'ticket')->distinct()->count('user_id');
        $posters = DB::table('listings')->where('created_at', '>=', $since)->distinct()->count('user_id');

        // Messages per ad among ads that went live in the window: Featured at some point vs never.
        $ads = DB::table('listings')->where('published_at', '>=', $since)
            ->leftJoin('conversations', 'conversations.listing_id', '=', 'listings.id')
            ->selectRaw('listings.id, (listings.featured_from IS NOT NULL) AS featured, COUNT(conversations.id) AS messages')
            ->groupBy('listings.id', 'listings.featured_from')->get();
        $average = function (bool $featured) use ($ads): float {
            $group = $ads->filter(fn ($a) => (bool) $a->featured === $featured);

            return $group->isEmpty() ? 0.0 : round($group->avg('messages'), 1);
        };

        $lapsed = DB::table('listings')->whereBetween('created_at', [now()->subDays(90), $since])
            ->whereNotIn('user_id', DB::table('listings')->where('created_at', '>=', $since)->select('user_id'))
            ->whereNotIn('user_id', DB::table('purchases')->where('status', 'paid')->select('user_id'))
            ->distinct()->count('user_id');

        return [
            'revenue' => $revenue,
            'payers' => $payers,
            'posters' => $posters,
            'plus_cancellations' => DB::table('purchases')->where('kind', 'membership')->where('canceled_at', '>=', $since)->count(),
            'plus_active' => DB::table('users')->where('plus_until', '>', now())->count(),
            'messages_featured' => $average(true),
            'messages_free' => $average(false),
            'lapsed' => $lapsed,
        ];
    }
}
