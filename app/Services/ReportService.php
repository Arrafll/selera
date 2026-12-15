<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /** Periods longer than this many days are grouped by month in the trend chart. */
    private const DAILY_LIMIT_DAYS = 31;

    /** Completed orders in the (inclusive) period; tenant-scoped via Order's global scope. */
    public function completedOrders(CarbonInterface $start, CarbonInterface $end): Builder
    {
        return Order::query()
            ->where('status', 'selesai')
            ->whereBetween('created_at', [$start, $end]);
    }

    public function summary(CarbonInterface $start, CarbonInterface $end): array
    {
        $orders = $this->completedOrders($start, $end)
            ->get(['id', 'total_price', 'discount_amount', 'created_at']);

        // Previous period of the same length, immediately before $start.
        $days = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $start->copy()->subDays($days)->startOfDay();
        $prev = $this->completedOrders($prevStart, $prevEnd)->get(['total_price', 'discount_amount']);

        $current = $this->totals($orders);
        $previous = $this->totals($prev);

        return [
            'kpi' => [
                'revenue'      => $current['revenue'],
                'orders'       => $current['orders'],
                'avg_order'    => $current['avg_order'],
                'discount'     => $current['discount'],
                'change'       => [
                    'revenue'   => $this->change($current['revenue'], $previous['revenue']),
                    'orders'    => $this->change($current['orders'], $previous['orders']),
                    'avg_order' => $this->change($current['avg_order'], $previous['avg_order']),
                    'discount'  => $this->change($current['discount'], $previous['discount']),
                ],
            ],
            'trend' => $this->trend($orders, $start, $end),
        ];
    }

    private function totals(Collection $orders): array
    {
        $count = $orders->count();
        $revenue = (float) $orders->sum('total_price');

        return [
            'revenue'   => $revenue,
            'orders'    => $count,
            'avg_order' => $count > 0 ? round($revenue / $count, 2) : 0.0,
            'discount'  => (float) $orders->sum('discount_amount'),
        ];
    }

    /** Percent change vs previous period; null when there is no baseline. */
    private function change(float|int $current, float|int $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function trend(Collection $orders, CarbonInterface $start, CarbonInterface $end): array
    {
        $monthly = $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1 > self::DAILY_LIMIT_DAYS;
        $key = $monthly ? 'Y-m' : 'Y-m-d';

        $grouped = $orders->groupBy(fn (Order $o) => $o->created_at->format($key));

        $points = [];
        $cursor = $monthly ? $start->copy()->startOfMonth() : $start->copy()->startOfDay();
        $last = $monthly ? $end->copy()->startOfMonth() : $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            $bucket = $grouped->get($cursor->format($key), collect());
            $points[] = [
                'label'   => $monthly ? $cursor->translatedFormat('M Y') : $cursor->translatedFormat('d M'),
                'revenue' => (float) $bucket->sum('total_price'),
                'orders'  => $bucket->count(),
            ];
            $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return ['granularity' => $monthly ? 'month' : 'day', 'points' => $points];
    }

    public static function parseRange(string $start, string $end): array
    {
        return [Carbon::parse($start)->startOfDay(), Carbon::parse($end)->endOfDay()];
    }
}
