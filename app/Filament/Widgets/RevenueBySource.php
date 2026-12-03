<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/** Where the money comes from: the last six months, one currency at a time. */
class RevenueBySource extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Revenue by source, last 6 months';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public ?string $filter = 'USD';

    /** label => [purchase kinds, colour] */
    private const SOURCES = [
        'Radio ads' => [['radio'], '#E31E24'],
        'Post boosts and fees' => [['boost', 'pack', 'posting'], '#F4B136'],
        'Plus and Pro members' => [['membership', 'pro'], '#4F46E5'],
        'Business plans and leads' => [['plan', 'lead'], '#0D9488'],
        'Ticket fees' => [[], '#A1A1AA'],
    ];

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdminOrAbove();
    }

    protected function getFilters(): array
    {
        return ['USD' => 'US$', 'CAD' => 'CA$'];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        return self::series($this->filter === 'CAD' ? 'CAD' : 'USD');
    }

    /** @return array{datasets: list<array{label: string, data: list<float>, backgroundColor: string}>, labels: list<string>} */
    public static function series(string $currency): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $months[$month->format('Y-m')] = $month->format('M Y');
        }
        $from = now()->startOfMonth()->subMonths(5);

        $paid = DB::table('purchases')->where('status', 'paid')->where('currency', $currency)->where('kind', '!=', 'ticket')->where('paid_at', '>=', $from)
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') AS month, kind, SUM(amount_cents) AS cents")->groupBy('month', 'kind')->get();
        $fees = DB::table('ticket_orders')->where('status', 'paid')->where('currency', $currency)->where('paid_at', '>=', $from)
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') AS month, SUM(fee_cents) AS cents")->groupBy('month')->pluck('cents', 'month');

        $datasets = [];
        foreach (self::SOURCES as $label => [$kinds, $colour]) {
            $data = [];
            foreach (array_keys($months) as $month) {
                $cents = $kinds === []
                    ? (int) ($fees[$month] ?? 0)
                    : (int) $paid->where('month', $month)->whereIn('kind', $kinds)->sum('cents');
                $data[] = $cents / 100;
            }
            $datasets[] = ['label' => $label, 'data' => $data, 'backgroundColor' => $colour];
        }

        return ['datasets' => $datasets, 'labels' => array_values($months)];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true, 'beginAtZero' => true]]];
    }
}
