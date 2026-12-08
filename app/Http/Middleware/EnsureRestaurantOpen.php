<?php

namespace App\Http\Middleware;

use App\Support\CurrentRestaurant;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer-facing routes of a deactivated restaurant show a notice instead.
 * The admin panel does not use this, so owners keep their access.
 */
class EnsureRestaurantOpen
{
    public const MESSAGE = 'Restoran ini sedang tidak menerima pesanan.';

    public function __construct(private CurrentRestaurant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $this->current->get();

        if (! $restaurant || $restaurant->is_active) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['error' => self::MESSAGE], 503);
        }

        // A form submitted from a page left open: move to a URL that can be reloaded.
        if (! $request->isMethod('GET') && $request->hasHeader('X-Inertia')) {
            return redirect()->route('restaurant.show', $restaurant->slug);
        }

        return Inertia::render('Order/Closed', ['name' => $restaurant->name, 'message' => self::MESSAGE])
            ->toResponse($request)
            ->setStatusCode(503);
    }
}
