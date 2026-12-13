<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use App\Support\RestaurantSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Platform overview. No tenant is active here, so every query on tenant-owned
 * data drops RestaurantScope explicitly. Only counts are sent: no money and no
 * customer data ever reaches this page.
 *
 * A period is the last N calendar days including today (app timezone,
 * Asia/Jakarta); the previous one is the N days before it. Cancelled orders are
 * never counted.
 */
class DashboardController extends Controller
{
    private const PERIODS = [7, 30];
    private const STUCK_AFTER_DAYS = 3;
    private const DEACTIVATED_WITHIN_DAYS = 7;
    private const DROP_MIN_PREVIOUS = 10;
    private const ATTENTION_LIMIT = 5;
    private const ACTIVITY_LIMIT = 10;

    public function __invoke(Request $request)
    {
        $period = (int) $request->query('period', 7);
        $period = in_array($period, self::PERIODS, true) ? $period : 7;

        $restaurants = $this->restaurants($this->dailyOrders($period), $period);
        $active = $restaurants->where('is_active', true);
        $inSetup = $active->filter(fn ($r) => $r['setup']['completed'] < RestaurantSetup::STEPS);
        $stuck = $inSetup->filter(fn ($r) => $r['created_at']->lt(now()->subDays(self::STUCK_AFTER_DAYS)));
        $orders = $restaurants->sum('orders');
        $ordersPrev = $restaurants->sum('orders_prev');

        return Inertia::render('SuperAdmin/Dashboard', [
            'period' => $period,
            'updatedAt' => now()->format('H.i'),
            'status' => [
                'restaurants' => $restaurants->count(),
                'active' => $active->count(),
                'inactive' => $restaurants->count() - $active->count(),
                'used' => $active->where('orders', '>', 0)->count(),
                'used_prev' => $active->where('orders_prev', '>', 0)->count(),
                'in_setup' => $inSetup->count(),
                'stuck' => $stuck->count(),
                'orders' => $orders,
                'orders_prev' => $ordersPrev,
                'orders_change_pct' => $this->changePct($orders, $ordersPrev),
            ],
            'funnel' => $this->funnel($restaurants),
            'attention' => $this->attention($active, $stuck, $restaurants, $period),
            'activity' => $this->activity($restaurants, $active),
        ]);
    }

    /**
     * Orders per restaurant per day over twice the period, in one query.
     *
     * @return Collection<int, Collection<string, int>> restaurant id => date => count
     */
    private function dailyOrders(int $period): Collection
    {
        return Order::withoutGlobalScope(RestaurantScope::class)
            ->notCancelled()
            ->where('created_at', '>=', today()->subDays($period * 2 - 1))
            ->selectRaw('restaurant_id, DATE(created_at) as day, COUNT(*) as aggregate')
            ->groupBy('restaurant_id', DB::raw('DATE(created_at)'))
            ->toBase()
            ->get()
            ->groupBy('restaurant_id')
            ->map(fn (Collection $rows) => $rows->mapWithKeys(fn ($row) => [$row->day => (int) $row->aggregate]));
    }

    private function restaurants(Collection $daily, int $period): Collection
    {
        $start = today()->subDays($period - 1)->toDateString();
        $lastSevenDays = collect(range(6, 0))->map(fn ($ago) => today()->subDays($ago)->toDateString());

        return RestaurantSetup::apply(Restaurant::query())
            ->withMax(['orders as last_order_at' => fn ($orders) => $orders
                ->withoutGlobalScope(RestaurantScope::class)
                ->notCancelled()], 'created_at')
            ->get()
            ->map(function (Restaurant $restaurant) use ($daily, $start, $lastSevenDays) {
                $days = $daily->get($restaurant->id, collect());
                $current = $days->filter(fn ($count, $day) => $day >= $start)->sum();

                return [
                    ...$restaurant->only('id', 'name', 'slug', 'is_active'),
                    'created_at' => $restaurant->created_at,
                    'deactivated_at' => $restaurant->deactivated_at,
                    'last_order_at' => $restaurant->last_order_at,
                    'setup' => RestaurantSetup::for($restaurant),
                    'orders' => $current,
                    'orders_prev' => $days->sum() - $current,
                    'daily' => $lastSevenDays->map(fn ($day) => $days->get($day, 0))->all(),
                ];
            });
    }

    /** Each stage is counted on its own, over all restaurants. */
    private function funnel(Collection $restaurants): array
    {
        $count = fn (string $step) => $restaurants->filter(fn ($r) => $r['setup'][$step])->count();

        $daysToFirstOrder = $restaurants
            ->filter(fn ($r) => $r['setup']['first_order_at'])
            ->map(fn ($r) => max(0, $this->daysBetween($r['created_at'], $r['setup']['first_order_at'])))
            ->median();

        return [
            'stages' => [
                ['label' => 'Dibuat', 'count' => $restaurants->count()],
                ['label' => 'Owner login', 'count' => $count('owner_logged_in')],
                ['label' => 'Menu', 'count' => $count('has_menu')],
                ['label' => 'Meja', 'count' => $count('has_table')],
                ['label' => 'Order pertama', 'count' => $count('has_order')],
            ],
            'median_days_to_first_order' => $daysToFirstOrder,
        ];
    }

    /** Stuck first, then dropping orders, then recently deactivated. */
    private function attention(Collection $active, Collection $stuck, Collection $restaurants, int $period): array
    {
        $stuckItems = $stuck->sortBy('created_at')->map(fn ($r) => [
            'id' => $r['id'],
            'name' => $r['name'],
            'type' => 'stuck',
            'label' => 'Macet ' . $this->daysBetween($r['created_at'], now()) . ' hari',
            'detail' => $this->missingSteps($r['setup']),
        ]);

        $dropItems = $active
            ->filter(fn ($r) => $r['orders_prev'] >= self::DROP_MIN_PREVIOUS && $r['orders'] * 2 <= $r['orders_prev'])
            ->sortBy(fn ($r) => $this->changePct($r['orders'], $r['orders_prev']))
            ->map(fn ($r) => [
                'id' => $r['id'],
                'name' => $r['name'],
                'type' => 'drop',
                'label' => 'Order −' . abs($this->changePct($r['orders'], $r['orders_prev'])) . '%',
                'detail' => $period === 7
                    ? "{$r['orders']} order minggu ini, minggu lalu {$r['orders_prev']}."
                    : "{$r['orders']} order dalam {$period} hari ini, {$period} hari sebelumnya {$r['orders_prev']}.",
            ]);

        $inactiveItems = $restaurants
            ->filter(fn ($r) => ! $r['is_active']
                && $r['deactivated_at']?->gte(now()->subDays(self::DEACTIVATED_WITHIN_DAYS)))
            ->sortByDesc('deactivated_at')
            ->map(function ($r) {
                $days = $this->daysBetween($r['deactivated_at'], now());

                return [
                    'id' => $r['id'],
                    'name' => $r['name'],
                    'type' => 'inactive',
                    'label' => 'Dinonaktifkan',
                    'detail' => $days === 0 ? 'Dinonaktifkan hari ini.' : "Dinonaktifkan {$days} hari lalu.",
                ];
            });

        $items = collect([...$stuckItems->values(), ...$dropItems->values(), ...$inactiveItems->values()]);

        return ['count' => $items->count(), 'items' => $items->take(self::ATTENTION_LIMIT)->values()];
    }

    private function missingSteps(array $setup): string
    {
        $empty = array_keys(array_filter(['menu' => ! $setup['has_menu'], 'meja' => ! $setup['has_table']]));

        return implode(' ', array_filter([
            $setup['owner_logged_in'] ? null : 'Owner belum pernah login.',
            $empty ? ucfirst(implode(' dan ', $empty)) . ' masih kosong sejak dibuat.' : null,
            $setup['has_order'] ? null : 'Belum ada order pertama.',
        ]));
    }

    /** Empty while no restaurant has ever had an order. */
    private function activity(Collection $restaurants, Collection $active): Collection
    {
        if ($restaurants->every(fn ($r) => $r['last_order_at'] === null)) {
            return collect();
        }

        return $active
            ->sortBy([['orders', 'desc'], ['name', 'asc']])
            ->take(self::ACTIVITY_LIMIT)
            ->values()
            ->map(fn ($r) => [
                'id' => $r['id'],
                'name' => $r['name'],
                'slug' => $r['slug'],
                'status' => $r['setup']['completed'] < RestaurantSetup::STEPS ? 'Persiapan' : 'Aktif',
                'orders' => $r['orders'],
                'orders_prev' => $r['orders_prev'],
                'change_pct' => $this->changePct($r['orders'], $r['orders_prev']),
                'daily' => $r['daily'],
                'last_order_at' => $r['last_order_at']?->toIso8601String(),
            ]);
    }

    /** Null when there is nothing to compare with. */
    private function changePct(int $current, int $previous): ?int
    {
        return $previous === 0 ? null : (int) round(($current - $previous) / $previous * 100);
    }

    /** Whole calendar days. */
    private function daysBetween(Carbon $from, Carbon $to): int
    {
        return (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay());
    }
}
