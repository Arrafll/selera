<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An order is only visible to the table session that placed it: same
 * restaurant, same table and same table session as the current session.
 *
 * Route model binding is already scoped to the session's restaurant; the
 * restaurant is compared here too, so the rule does not rest on the scope alone.
 *
 * Answers 404 (not 403) so a stranger cannot tell whether the order exists.
 */
class EnsureOrderOwnership
{
    public function handle(Request $request, Closure $next): Response
    {
        $order = $request->route('order');
        $table = $request->session()->get('table');

        abort_unless(
            is_array($table)
                && isset($table['session_id'], $table['id'], $table['restaurant_id'])
                && $order->table_session_id === $table['session_id']
                && (int) $order->table_id === (int) $table['id']
                && (int) $order->restaurant_id === (int) $table['restaurant_id'],
            404
        );

        return $next($request);
    }
}
