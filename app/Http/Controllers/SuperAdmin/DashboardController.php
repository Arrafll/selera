<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use App\Models\User;
use Inertia\Inertia;

/**
 * Platform overview. No tenant is active here, so every query on tenant-owned
 * data drops RestaurantScope explicitly. Only aggregates are sent: no customer
 * data (names, phone numbers) ever reaches this page.
 */
class DashboardController extends Controller
{
    private const ATTENTION_LIMIT = 10;

    public function __invoke()
    {
        $attention = Restaurant::query()->needingAttention();

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => [
                'active' => Restaurant::where('is_active', true)->count(),
                'inactive' => Restaurant::where('is_active', false)->count(),
                'ordersToday' => Order::withoutGlobalScope(RestaurantScope::class)
                    ->where('created_at', '>=', today())
                    ->count(),
                'idle' => Restaurant::query()->idle()->count(),
            ],
            'idleDays' => Restaurant::IDLE_DAYS,
            'attention' => [
                'total' => (clone $attention)->count(),
                'items' => $attention->withActivity()
                    ->orderBy('name')
                    ->limit(self::ATTENTION_LIMIT)
                    ->get()
                    ->map(fn (Restaurant $restaurant) => [
                        ...$restaurant->only('id', 'name', 'slug'),
                        'reasons' => $restaurant->attentionReasons(),
                    ]),
            ],
            'latest' => Restaurant::query()
                ->latest()
                ->latest('id')
                ->limit(5)
                ->get(['id', 'name', 'slug', 'is_active', 'created_at'])
                ->map(fn (Restaurant $restaurant) => [
                    ...$restaurant->only('id', 'name', 'slug', 'is_active'),
                    'created_at' => $restaurant->created_at?->toIso8601String(),
                ]),
            'system' => [
                'environment' => app()->environment(),
                'owners' => User::where('role', User::ROLE_OWNER)->count(),
            ],
        ]);
    }
}
