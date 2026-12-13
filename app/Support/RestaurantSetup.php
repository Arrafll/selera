<?php

namespace App\Support;

use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The single definition of "how far has this restaurant been set up".
 * apply() adds everything to one query, however many restaurants there are;
 * for() reads the result from each row.
 */
class RestaurantSetup
{
    public const STEPS = 4;

    public static function apply(Builder $query): Builder
    {
        $unscoped = fn ($relation) => $relation->withoutGlobalScope(RestaurantScope::class);
        $placed = fn ($orders) => $orders->withoutGlobalScope(RestaurantScope::class)->notCancelled();

        return $query
            ->withExists([
                'owners as owner_logged_in' => fn ($owners) => $owners->whereNotNull('last_login_at'),
                'menus as has_menu' => $unscoped,
                'tables as has_table' => $unscoped,
            ])
            ->withMin(['orders as first_order_at' => $placed], 'created_at');
    }

    /**
     * Needs a restaurant loaded through apply().
     *
     * @return array{owner_logged_in: bool, has_menu: bool, has_table: bool, has_order: bool, completed: int, first_order_at: ?\Illuminate\Support\Carbon}
     */
    public static function for(Restaurant $restaurant): array
    {
        $steps = [
            'owner_logged_in' => (bool) $restaurant->owner_logged_in,
            'has_menu' => (bool) $restaurant->has_menu,
            'has_table' => (bool) $restaurant->has_table,
            'has_order' => $restaurant->first_order_at !== null,
        ];

        return $steps + [
            'completed' => count(array_filter($steps)),
            'first_order_at' => $restaurant->first_order_at,
        ];
    }
}
