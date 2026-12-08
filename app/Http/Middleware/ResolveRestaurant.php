<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\Scopes\RestaurantScope;
use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides which restaurant (tenant) a web request belongs to.
 *
 *  - Super admin panel: none, it is not bound to a restaurant.
 *  - Admin panel: the logged-in owner's restaurant.
 *  - /r/{restaurant:slug}/...: the restaurant with that slug.
 *  - QR entry /order/{qr_token}: the restaurant that owns the table.
 *  - Everything else: the restaurant of the table stored in the session.
 *
 * Runs before route model binding (see bootstrap/app.php), so bound models are
 * already scoped. The scope is bypassed here on purpose: these lookups are what
 * establish it.
 *
 * Deactivated restaurants are resolved too; the restaurant.open middleware
 * decides what customers see for them.
 */
class ResolveRestaurant
{
    public function __construct(private CurrentRestaurant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $previous = $this->current->get();
        $this->current->set($this->resolve($request));

        try {
            return $next($request);
        } finally {
            $this->current->set($previous);
        }
    }

    /**
     * The restaurant of the scanned table kept in the session, or null if there
     * is none or the two ids no longer match.
     */
    public static function fromTableSession(Request $request): ?Restaurant
    {
        $tableId = $request->session()->get('table.id');
        $restaurantId = $request->session()->get('table.restaurant_id');

        if (! $tableId || ! $restaurantId) {
            return null;
        }

        $tableExists = RestaurantTable::withoutGlobalScope(RestaurantScope::class)
            ->whereKey($tableId)
            ->where('restaurant_id', $restaurantId)
            ->exists();

        return $tableExists ? Restaurant::find($restaurantId) : null;
    }

    private function resolve(Request $request): ?Restaurant
    {
        // Checked first: its {restaurant} parameter is an id, not a public slug.
        if ($request->is('superadmin', 'superadmin/*')) {
            return null;
        }

        if ($request->is('admin', 'admin/*')) {
            return $this->forAdmin($request);
        }

        // Still the raw slug: route model binding has not run yet.
        if ($slug = $request->route('restaurant')) {
            return Restaurant::where('slug', $slug)->firstOrFail();
        }

        if ($request->routeIs('order.enter')) {
            return $this->fromQrToken($request->route('qr_token'));
        }

        $restaurant = self::fromTableSession($request);

        // Order pages bind a scoped model before any route middleware runs,
        // so without a restaurant they have to stop here.
        abort_if(! $restaurant && $request->routeIs('order.success', 'orders.review.*'), 404);

        return $restaurant;
    }

    /** Rejects super admins and owners without a restaurant. */
    private function forAdmin(Request $request): ?Restaurant
    {
        $user = $request->user();

        // Guests are redirected by admin.auth; login and logout need no tenant.
        if ($user && ! $request->routeIs('admin.login', 'admin.login.post', 'admin.logout')) {
            abort_unless($user->isOwner(), 403);
        }

        return $user?->restaurant;
    }

    /** 404 if the token is unknown. */
    private function fromQrToken(string $qrToken): Restaurant
    {
        $restaurant = RestaurantTable::withoutGlobalScope(RestaurantScope::class)
            ->where('qr_token', $qrToken)
            ->first()
            ?->restaurant;

        abort_unless($restaurant !== null, 404);

        return $restaurant;
    }
}
