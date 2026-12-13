<?php

namespace App\Http\Middleware;

use App\Http\Controllers\CartController;
use App\Support\Branding;
use App\Support\CurrentRestaurant;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $sessionId = $request->session()->get('table.session_id');
        $cart      = $sessionId && app(CurrentRestaurant::class)->has()
            ? CartController::cartForSession($sessionId)
            : [];
        $cartCount = array_sum(array_column($cart, 'quantity'));

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only('name', 'email', 'restaurant_id'),
            ],
            'flash' => [
                'success'  => fn() => $request->session()->get('success'),
                'error'    => fn() => $request->session()->get('error'),
                'discount' => fn() => $request->session()->get('discount'),
                // Super admin: a reset owner password, shown once.
                'new_password' => fn() => $request->session()->get('new_password'),
            ],
            // Release version, shown in the super admin sidebar only.
            'appVersion' => fn() => $request->user()?->isSuperAdmin()
                ? (config('app.version') ?: '-')
                : null,
            // Full cart shared globally so Order/Index can react to add/remove
            // without a separate cart-page navigation.
            'cart'      => $cart,
            'cartCount' => $cartCount,
            // Table context shared globally – components can show table name
            // without extra props threading.  table.id is INTENTIONALLY omitted.
            'tableContext' => fn() => $request->session()->has('table')
                ? ['name' => $request->session()->get('table.name')]
                : null,
            'ziggy' => fn() => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            // Browser tab name: the platform for staff pages, else the restaurant.
            'siteName' => fn() => $request->is('admin', 'admin/*', 'superadmin', 'superadmin/*')
                ? Branding::PLATFORM_NAME
                : Branding::title(app(CurrentRestaurant::class)->get()),
            // Resolved late, after the tenant is known. Defaults when there is none.
            'restaurant' => fn() => [
                'branding' => Branding::for(app(CurrentRestaurant::class)->get()),
            ],
            // Chat widget: customer pages with a table session only. Just the
            // switch and the label; nothing about keys, model or quota.
            'chatbot' => fn() => $this->chatbot($request),
            // Only the admin panel listens for events; customers get nothing.
            'pusher' => fn() => $request->user()?->isOwner()
                ? [
                    'key' => config('broadcasting.connections.pusher.key'),
                    'cluster' => config('broadcasting.connections.pusher.options.cluster'),
                ]
                : null,
        ];
    }

    /** @return array{enabled: bool, label: string}|null */
    private function chatbot(Request $request): ?array
    {
        $restaurant = app(CurrentRestaurant::class)->get();
        $tableRestaurantId = $request->session()->get('table.restaurant_id');

        if (
            ! $restaurant
            || ! $request->session()->has('table.session_id')
            || (int) $tableRestaurantId !== $restaurant->id
            || $request->is('admin', 'admin/*', 'superadmin', 'superadmin/*')
        ) {
            return null;
        }

        return [
            'enabled' => (bool) config('services.chatbot.global_enabled') && $restaurant->chatbot_enabled,
            'label' => $restaurant->chatbot_label ?: 'Asisten',
        ];
    }
}
