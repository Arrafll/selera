<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Inertia\Inertia;

class RestaurantController extends Controller
{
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
