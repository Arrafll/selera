<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An order is only visible to the table session that placed it.
 *
 * Answers 404 (not 403) so a stranger cannot tell whether the order exists.
 */
class EnsureOrderOwnership
{
    public function handle(Request $request, Closure $next): Response
    {
        $order = $request->route('order');
        $sessionId = $request->session()->get('table.session_id');

        abort_unless(
            $sessionId !== null
                && $order->table_session_id === $sessionId
                && $order->table_id === $request->session()->get('table.id'),
            404
        );

        return $next($request);
    }
}
