<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Inertia\Inertia;

class RestaurantController extends Controller
{
    /** `/` has no page of its own yet: send visitors to the first active restaurant. */
    public function home()
    {
        $restaurant = Restaurant::where('is_active', true)->orderBy('id')->firstOrFail();

        return redirect()->route('restaurant.show', $restaurant->slug);
    }

    /** Public landing page. ResolveRestaurant has already 404'd inactive ones. */
    public function show(Restaurant $restaurant)
    {
        return Inertia::render('Landing', [
            'company' => [
                ...$restaurant->only('name', 'tagline', 'description', 'address', 'phone', 'opening_hours'),
                'logo' => $restaurant->logo_path ? asset($restaurant->logo_path) : null,
                'hero_image' => $restaurant->hero_image_path ? asset($restaurant->hero_image_path) : null,
            ],
        ]);
    }
}
