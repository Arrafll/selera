<?php

namespace App\Http\Middleware;

use App\Models\CartItem;
use App\Models\Scopes\RestaurantScope;
use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures a valid table session exists before allowing cart / order actions.
 *
 * Users MUST arrive via /order/{qr_token} to establish a table session.
 * This prevents:
 *  - Direct URL access to cart/checkout without a table context
 *  - Manual table switching by changing URLs
 *  - Orders submitted without a table reference
 *
 * The active tenant is the restaurant stored with the table in the session
 * (session('table.restaurant_id')), never anything the client sends.
 */
class EnsureTableSession
{
    public function handle(Request $request, Closure $next): Response
    {
        // Null when there was no scan, the table no longer exists, or it now
        // belongs to another restaurant than the one stored with it.
        $restaurant = ResolveRestaurant::fromTableSession($request);

        // A deactivated restaurant takes no orders. Normally restaurant.open has
        // already answered with its notice; this keeps the rule on any route.
        if ($restaurant && ! $restaurant->is_active) {
            $restaurant = null;
        }

        if (! $restaurant) {
            $this->forgetTable($request);

            // Inertia / XHR requests get a JSON error so the SPA can handle it
            if ($request->wantsJson() || $request->hasHeader('X-Inertia')) {
                return response()->json([
                    'message' => 'No table session. Please scan the QR code at your table.',
                ], 403);
            }

            // Full-page browser request → render a friendly Inertia error page
            return Inertia::render('Order/NoTable')
                ->toResponse($request)
                ->setStatusCode(403);
        }

        app(CurrentRestaurant::class)->set($restaurant);

        return $next($request);
    }

    /** Drops a table session that is no longer valid, and its cart. */
    private function forgetTable(Request $request): void
    {
        $sessionId = $request->session()->get('table.session_id');
        $restaurantId = $request->session()->get('table.restaurant_id');

        if ($sessionId) {
            // Scope dropped EXPLICITLY: no tenant is active for an invalid
            // session. Pinned to that session (and its restaurant) instead.
            CartItem::withoutGlobalScope(RestaurantScope::class)
                ->where('session_id', $sessionId)
                ->when($restaurantId, fn ($query) => $query->where('restaurant_id', $restaurantId))
                ->delete();
        }

        $request->session()->forget('table');
    }
}
